#!/usr/bin/env node

// execSync removed as it's not used in this file
import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';
import * as sass from 'sass';
import chokidar from 'chokidar';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const rootDir = path.join(__dirname, '..');

/**
 * AssetBuilder - Node.js-based asset compilation system
 * 
 * Provides SCSS compilation, JavaScript bundling, and file watching
 * with hot-reload support for development.
 */
class AssetBuilder {
  constructor(options = {}) {
    this.rootDir = options.rootDir || rootDir;
    this.sassDir = path.join(this.rootDir, 'sass');
    this.jsDir = path.join(this.rootDir, 'public', 'static', 'functions');
    this.outputDir = path.join(this.rootDir, 'public', 'static');
    this.configPath = path.join(this.rootDir, 'tmp', 'config-css.js');
    
    this.isDevelopment = process.env.NODE_ENV !== 'production';
    this.isWatching = false;
    this.watchers = [];
    
    this.config = this.loadConfig();
    this.validateEnvironment();
  }

  /**
   * Load configuration from environment and defaults
   */
  loadConfig() {
    return {
      SITE_HOST: process.env.SITE_HOST || 'localhost',
      SITE_NAME: process.env.SITE_NAME || 'Gazelle',
      SITE_URL: process.env.SITE_URL || 'http://localhost:7001',
      STATIC_SERVER: process.env.STATIC_SERVER || '/static',
    };
  }

  /**
   * Validate environment and required directories
   */
  validateEnvironment() {
    const requiredDirs = [this.sassDir, this.jsDir];
    
    for (const dir of requiredDirs) {
      if (!fs.existsSync(dir)) {
        throw new Error(`Required directory not found: ${dir}`);
      }
    }
    
    // Ensure output directories exist
    const outputDirs = [
      path.join(this.outputDir, 'styles'),
      path.join(this.outputDir, 'bundles'),
      path.dirname(this.configPath),
    ];
    
    for (const dir of outputDirs) {
      if (!fs.existsSync(dir)) {
        fs.mkdirSync(dir, { recursive: true });
      }
    }
  }

  /**
   * Build all assets
   */
  async buildAll() {
    this.log('Starting asset build process...');
    
    try {
      await this.generateConfigFile();
      await this.buildScss();
      await this.buildJavaScript();
      
      this.log('Asset build completed successfully');
      return true;
    } catch (error) {
      this.log(`Asset build failed: ${error.message}`, 'error');
      return false;
    }
  }

  /**
   * Generate configuration file for SCSS compilation
   */
  async generateConfigFile() {
    const configJson = JSON.stringify(this.config, null, 2);
    fs.writeFileSync(this.configPath, configJson);
    this.log(`Generated configuration file: ${this.configPath}`);
  }

  /**
   * Build SCSS files with enhanced error handling
   */
  async buildScss() {
    this.log('Building SCSS files...');
    
    const sassOptions = {
      functions: {
        'config($key)': (args) => {
          const key = args[0].assertString('key').toString().replace(/^['"]+|['"]+$/g, '');
          if (!this.config[key]) {
            throw new Error(`Unknown config key: ${key}`);
          }
          return new sass.SassString(this.config[key]);
        },
      },
      sourceMap: this.isDevelopment,
      style: this.isDevelopment ? 'expanded' : 'compressed',
    };

    const skipItems = ['opendyslexic'];
    const stylesDir = path.join(this.outputDir, 'styles');
    
    try {
      const items = fs.readdirSync(this.sassDir, { withFileTypes: true });
      
      for (const item of items) {
        if (skipItems.includes(item.name) || item.name.endsWith('.swp')) {
          continue;
        }
        
        let sourceFile, outputFile, outputSourcemap;
        
        if (item.isDirectory()) {
          const outputDir = path.join(stylesDir, item.name);
          if (!fs.existsSync(outputDir)) {
            fs.mkdirSync(outputDir, { recursive: true });
          }
          
          sourceFile = path.join(this.sassDir, item.name, 'style.scss');
          outputFile = path.join(outputDir, 'style.css');
          outputSourcemap = path.join(outputDir, 'style.css.map');
        } else {
          sourceFile = path.join(this.sassDir, item.name);
          outputFile = path.join(stylesDir, item.name.replace('.scss', '.css'));
          outputSourcemap = path.join(stylesDir, item.name.replace('.scss', '.css.map'));
        }
        
        if (!fs.existsSync(sourceFile)) {
          continue;
        }
        
        try {
          const result = sass.compile(sourceFile, sassOptions);
          fs.writeFileSync(outputFile, result.css);
          
          if (result.sourceMap) {
            const sourceMap = {
              ...result.sourceMap,
              sources: result.sourceMap.sources.map(source => 
                source.replace(/^(.+)\/sass/, './sass')
              ),
            };
            fs.writeFileSync(outputSourcemap, JSON.stringify(sourceMap, null, 2));
          }
          
          this.log(`Compiled: ${path.relative(this.rootDir, sourceFile)}`);
        } catch (error) {
          this.log(`SCSS compilation error in ${sourceFile}: ${error.message}`, 'error');
        }
      }
      
      this.log('SCSS compilation completed');
      return true;
    } catch (error) {
      this.log(`SCSS compilation failed: ${error.message}`, 'error');
      return false;
    }
  }

  /**
   * Build JavaScript bundles with optimization
   */
  async buildJavaScript() {
    this.log('Building JavaScript files...');
    
    try {
      const bundles = this.getJavaScriptBundles();
      const bundlesDir = path.join(this.outputDir, 'bundles');
      
      if (!fs.existsSync(bundlesDir)) {
        fs.mkdirSync(bundlesDir, { recursive: true });
      }
      
      for (const [bundleName, files] of Object.entries(bundles)) {
        await this.createBundle(bundleName, files);
      }
      
      // Create a manifest file for cache busting
      await this.createBundleManifest();
      
      this.log('JavaScript bundling completed');
      return true;
    } catch (error) {
      this.log(`JavaScript bundling failed: ${error.message}`, 'error');
      return false;
    }
  }

  /**
   * Get JavaScript bundle configuration
   */
  getJavaScriptBundles() {
    return {
      core: [
        'global.js',
        'cookie.js',
        'bbcode.js',
        'notifications.js',
      ],
      admin: [
        'admin.js',
        'user_perm.js',
        'reports.js',
        'reportsv2.js',
      ],
      torrent: [
        'torrent.js',
        'upload.js',
        'validate_upload.js',
        'cover_art.js',
        'release_sort.js',
      ],
      forum: [
        'comments.js',
        'textareapreview.class.js',
        'forum_search.js',
        'subscriptions.js',
      ],
      user: [
        'user.js',
        'user-hover.js',
        'user_settings.js',
        'user_notifications.js',
        'preview_paranoia.js',
      ],
      browse: [
        'browse.js',
        'sort.js',
        'collage.js',
        'requests.js',
      ],
      media: [
        'lastfm.js',
        'musicbrainz.js',
        'artist_cloud.js',
        'artist_edit.js',
      ],
    };
  }

  /**
   * Create a JavaScript bundle
   */
  async createBundle(bundleName, files) {
    const bundleContent = [];
    const bundleHeader = [
      `/* Bundle: ${bundleName} */`,
      `/* Generated: ${new Date().toISOString()} */`,
      `/* Environment: ${this.isDevelopment ? 'development' : 'production'} */`,
      '',
    ];
    
    bundleContent.push(...bundleHeader);
    
    for (const file of files) {
      const filePath = path.join(this.jsDir, file);
      
      if (!fs.existsSync(filePath)) {
        this.log(`Warning: JavaScript file not found: ${file}`, 'warning');
        continue;
      }
      
      try {
        const content = fs.readFileSync(filePath, 'utf8');
        bundleContent.push(`/* File: ${file} */`);
        bundleContent.push(content);
        bundleContent.push('');
      } catch (error) {
        this.log(`Error reading ${file}: ${error.message}`, 'error');
      }
    }
    
    let finalContent = bundleContent.join('\n');
    
    // Add source map support for development
    if (this.isDevelopment) {
      finalContent += `\n//# sourceMappingURL=${bundleName}.js.map`;
      await this.createSourceMap(bundleName, files);
    } else {
      // Minify for production
      finalContent = this.minifyJavaScript(finalContent);
    }
    
    const outputPath = path.join(this.outputDir, 'bundles', `${bundleName}.js`);
    fs.writeFileSync(outputPath, finalContent);
    
    this.log(`Created bundle: ${bundleName}.js (${this.formatBytes(finalContent.length)})`);
  }

  /**
   * Create source map for JavaScript bundle
   */
  async createSourceMap(bundleName, files) {
    const sourceMap = {
      version: 3,
      file: `${bundleName}.js`,
      sources: files.map(file => `../functions/${file}`),
      names: [],
      mappings: '',
    };
    
    const sourceMapPath = path.join(this.outputDir, 'bundles', `${bundleName}.js.map`);
    fs.writeFileSync(sourceMapPath, JSON.stringify(sourceMap, null, 2));
  }

  /**
   * Create bundle manifest for cache busting
   */
  async createBundleManifest() {
    const bundlesDir = path.join(this.outputDir, 'bundles');
    const manifest = {};
    
    if (fs.existsSync(bundlesDir)) {
      const files = fs.readdirSync(bundlesDir);
      
      for (const file of files) {
        if (file.endsWith('.js') && !file.endsWith('.map')) {
          const filePath = path.join(bundlesDir, file);
          const stats = fs.statSync(filePath);
          const hash = await this.generateFileHash(filePath);
          
          manifest[file] = {
            size: stats.size,
            hash: hash,
            modified: stats.mtime.toISOString(),
          };
        }
      }
    }
    
    const manifestPath = path.join(bundlesDir, 'manifest.json');
    fs.writeFileSync(manifestPath, JSON.stringify(manifest, null, 2));
    
    this.log('Created bundle manifest');
  }

  /**
   * Generate file hash for cache busting
   */
  async generateFileHash(filePath) {
    const crypto = await import('crypto');
    const content = fs.readFileSync(filePath);
    return crypto.createHash('md5').update(content).digest('hex').substring(0, 8);
  }

  /**
   * Simple JavaScript minification
   */
  minifyJavaScript(content) {
    // Remove comments
    content = content.replace(/\/\*[\s\S]*?\*\//g, '');
    content = content.replace(/\/\/.*$/gm, '');
    
    // Remove extra whitespace
    content = content.replace(/\s+/g, ' ');
    content = content.replace(/;\s*}/g, ';}');
    content = content.replace(/{\s*/g, '{');
    content = content.replace(/}\s*/g, '}');
    
    return content.trim();
  }

  /**
   * Start file watching for development
   */
  async startWatching() {
    if (this.isWatching) {
      return;
    }
    
    this.log('Starting file watcher for development...');
    this.isWatching = true;
    
    // Watch SCSS files
    const scssWatcher = chokidar.watch(path.join(this.sassDir, '**/*.scss'), {
      ignored: /node_modules/,
      persistent: true,
    });
    
    scssWatcher.on('change', (filePath) => {
      this.log(`SCSS file changed: ${path.relative(this.rootDir, filePath)}`);
      this.buildScss();
    });
    
    // Watch JavaScript files
    const jsWatcher = chokidar.watch(path.join(this.jsDir, '*.js'), {
      ignored: /node_modules/,
      persistent: true,
    });
    
    jsWatcher.on('change', (filePath) => {
      this.log(`JavaScript file changed: ${path.relative(this.rootDir, filePath)}`);
      this.buildJavaScript();
    });
    
    this.watchers.push(scssWatcher, jsWatcher);
    
    this.log('File watcher started. Press Ctrl+C to stop.');
    
    // Handle graceful shutdown
    process.on('SIGINT', () => {
      this.stopWatching();
      process.exit(0);
    });
  }

  /**
   * Stop file watching
   */
  stopWatching() {
    if (!this.isWatching) {
      return;
    }
    
    this.log('Stopping file watcher...');
    
    for (const watcher of this.watchers) {
      watcher.close();
    }
    
    this.watchers = [];
    this.isWatching = false;
    
    this.log('File watcher stopped');
  }

  /**
   * Get build statistics
   */
  getBuildStats() {
    const stats = {
      scss_files: 0,
      js_files: 0,
      css_output_size: 0,
      js_output_size: 0,
      bundles: {},
      last_build: new Date().toISOString(),
    };
    
    // Count SCSS files
    try {
      const scssFiles = this.getFilesRecursive(this.sassDir, '.scss');
      stats.scss_files = scssFiles.length;
    } catch (error) {
      this.log(`Error counting SCSS files: ${error.message}`, 'warning');
    }
    
    // Count JavaScript files
    try {
      const jsFiles = fs.readdirSync(this.jsDir).filter(file => file.endsWith('.js'));
      stats.js_files = jsFiles.length;
    } catch (error) {
      this.log(`Error counting JS files: ${error.message}`, 'warning');
    }
    
    // Get output sizes
    const stylesDir = path.join(this.outputDir, 'styles');
    if (fs.existsSync(stylesDir)) {
      stats.css_output_size = this.getDirectorySize(stylesDir);
    }
    
    const bundlesDir = path.join(this.outputDir, 'bundles');
    if (fs.existsSync(bundlesDir)) {
      stats.js_output_size = this.getDirectorySize(bundlesDir);
      
      // Get individual bundle stats
      try {
        const bundleFiles = fs.readdirSync(bundlesDir).filter(file => 
          file.endsWith('.js') && !file.endsWith('.map')
        );
        
        for (const file of bundleFiles) {
          const filePath = path.join(bundlesDir, file);
          const fileStats = fs.statSync(filePath);
          stats.bundles[file] = {
            size: fileStats.size,
            size_formatted: this.formatBytes(fileStats.size),
          };
        }
      } catch (error) {
        this.log(`Error getting bundle stats: ${error.message}`, 'warning');
      }
    }
    
    return stats;
  }

  /**
   * Get files recursively
   */
  getFilesRecursive(dir, extension) {
    const files = [];
    
    const readDir = (currentDir) => {
      const items = fs.readdirSync(currentDir, { withFileTypes: true });
      
      for (const item of items) {
        const fullPath = path.join(currentDir, item.name);
        
        if (item.isDirectory()) {
          readDir(fullPath);
        } else if (item.name.endsWith(extension)) {
          files.push(fullPath);
        }
      }
    };
    
    readDir(dir);
    return files;
  }

  /**
   * Get directory size in bytes
   */
  getDirectorySize(directory) {
    let size = 0;
    
    try {
      const files = this.getFilesRecursive(directory, '');
      
      for (const file of files) {
        const stats = fs.statSync(file);
        size += stats.size;
      }
    } catch (error) {
      this.log(`Error calculating directory size: ${error.message}`, 'warning');
    }
    
    return size;
  }

  /**
   * Format bytes to human readable format
   */
  formatBytes(bytes) {
    if (bytes === 0) return '0 Bytes';
    
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
  }

  /**
   * Clean build artifacts
   */
  clean() {
    this.log('Cleaning build artifacts...');
    
    const dirsToClean = [
      path.join(this.outputDir, 'styles'),
      path.join(this.outputDir, 'bundles'),
    ];
    
    for (const dir of dirsToClean) {
      if (fs.existsSync(dir)) {
        fs.rmSync(dir, { recursive: true, force: true });
        this.log(`Cleaned: ${path.relative(this.rootDir, dir)}`);
      }
    }
    
    // Clean config file
    if (fs.existsSync(this.configPath)) {
      fs.unlinkSync(this.configPath);
      this.log(`Cleaned: ${path.relative(this.rootDir, this.configPath)}`);
    }
    
    this.log('Build artifacts cleaned');
  }

  /**
   * Log a message with timestamp
   */
  log(message, level = 'info') {
    const timestamp = new Date().toISOString();
    const levelUpper = level.toUpperCase();
    const colors = {
      info: '\x1b[36m',    // cyan
      warning: '\x1b[33m', // yellow
      error: '\x1b[31m',   // red
      success: '\x1b[32m', // green
    };
    
    const color = colors[level] || colors.info;
    const reset = '\x1b[0m';
    
    console.log(`${color}[${timestamp}] [${levelUpper}]${reset} ${message}`);
  }
}

// CLI interface
if (import.meta.url === `file://${process.argv[1]}`) {
  const command = process.argv[2] || 'build';
  const builder = new AssetBuilder();
  
  switch (command) {
    case 'build':
      await builder.buildAll();
      break;
      
    case 'watch':
      await builder.buildAll();
      await builder.startWatching();
      break;
      
    case 'clean':
      builder.clean();
      break;
      
    case 'stats':
      const stats = builder.getBuildStats();
      console.log(JSON.stringify(stats, null, 2));
      break;
      
    default:
      console.log('Usage: node asset-builder.mjs [build|watch|clean|stats]');
      process.exit(1);
  }
}

export default AssetBuilder;