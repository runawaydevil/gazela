#!/usr/bin/env node

import AssetBuilder from './asset-builder.mjs';
import HotReloadServer from './hot-reload-server.mjs';
import { spawn } from 'child_process';
import path from 'path';
import { fileURLToPath } from 'url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const rootDir = path.join(__dirname, '..');

/**
 * DevServer - Integrated development server
 * 
 * Combines asset building with hot-reload functionality for
 * a complete development experience.
 */
class DevServer {
  constructor(options = {}) {
    this.rootDir = options.rootDir || rootDir;
    this.hotReloadPort = options.hotReloadPort || 3001;
    this.proxyPort = options.proxyPort || 7001;
    this.host = options.host || 'localhost';
    
    this.assetBuilder = null;
    this.hotReloadServer = null;
    this.isRunning = false;
  }

  /**
   * Start the development server
   */
  async start() {
    this.log('Starting development server...');
    
    try {
      // Initialize asset builder
      this.assetBuilder = new AssetBuilder({
        rootDir: this.rootDir,
      });
      
      // Initial build
      this.log('Building assets...');
      const buildSuccess = await this.assetBuilder.buildAll();
      
      if (!buildSuccess) {
        throw new Error('Initial asset build failed');
      }
      
      // Start hot-reload server
      this.hotReloadServer = new HotReloadServer({
        rootDir: this.rootDir,
        port: this.hotReloadPort,
        proxyPort: this.proxyPort,
        host: this.host,
      });
      
      const hotReloadSuccess = await this.hotReloadServer.start();
      
      if (!hotReloadSuccess) {
        throw new Error('Hot-reload server failed to start');
      }
      
      // Start integrated file watching
      await this.startIntegratedWatching();
      
      this.isRunning = true;
      
      this.log('Development server started successfully!');
      this.log('');
      this.log('🚀 Development URLs:');
      this.log(`   Application: http://${this.host}:${this.proxyPort}`);
      this.log(`   Hot Reload:  http://${this.host}:${this.hotReloadPort}`);
      this.log('');
      this.log('📁 Watching:');
      this.log('   - SCSS files for compilation');
      this.log('   - JavaScript files for bundling');
      this.log('   - CSS files for hot-reload');
      this.log('   - Template files for page reload');
      this.log('');
      this.log('💡 Add this to your HTML for hot-reload:');
      this.log(`   <script src="http://${this.host}:${this.hotReloadPort}/hot-reload.js"></script>`);
      this.log('');
      this.log('Press Ctrl+C to stop the server');
      
      return true;
    } catch (error) {
      this.log(`Failed to start development server: ${error.message}`, 'error');
      await this.stop();
      return false;
    }
  }

  /**
   * Start integrated file watching that triggers both builds and hot-reload
   */
  async startIntegratedWatching() {
    // The hot-reload server already watches for changes
    // We just need to integrate with the asset builder
    
    // Override the hot-reload server's SCSS and JS function handlers
    // to trigger rebuilds
    const originalHandleSassChange = this.hotReloadServer.handleSassChange.bind(this.hotReloadServer);
    const originalHandleJsFunctionChange = this.hotReloadServer.handleJsFunctionChange.bind(this.hotReloadServer);
    
    this.hotReloadServer.handleSassChange = async (filePath) => {
      this.log(`SCSS file changed: ${path.relative(this.rootDir, filePath)}`);
      
      // Trigger SCSS rebuild
      const success = await this.assetBuilder.buildScss();
      
      if (success) {
        this.log('SCSS rebuild completed');
        // The hot-reload server will detect the CSS changes and reload them
      } else {
        this.log('SCSS rebuild failed', 'error');
      }
      
      // Call original handler for broadcasting
      originalHandleSassChange(filePath);
    };
    
    this.hotReloadServer.handleJsFunctionChange = async (filePath) => {
      this.log(`JS function changed: ${path.relative(this.rootDir, filePath)}`);
      
      // Trigger JavaScript rebuild
      const success = await this.assetBuilder.buildJavaScript();
      
      if (success) {
        this.log('JavaScript rebuild completed');
        // The hot-reload server will detect the bundle changes and reload them
      } else {
        this.log('JavaScript rebuild failed', 'error');
      }
      
      // Call original handler for broadcasting
      originalHandleJsFunctionChange(filePath);
    };
  }

  /**
   * Stop the development server
   */
  async stop() {
    if (!this.isRunning) {
      return;
    }
    
    this.log('Stopping development server...');
    
    try {
      // Stop hot-reload server
      if (this.hotReloadServer) {
        await this.hotReloadServer.stop();
      }
      
      // Stop asset builder watching (if it was started)
      if (this.assetBuilder && this.assetBuilder.stopWatching) {
        this.assetBuilder.stopWatching();
      }
      
      this.isRunning = false;
      this.log('Development server stopped');
    } catch (error) {
      this.log(`Error stopping development server: ${error.message}`, 'error');
    }
  }

  /**
   * Get server status
   */
  getStatus() {
    return {
      running: this.isRunning,
      hotReloadPort: this.hotReloadPort,
      proxyPort: this.proxyPort,
      host: this.host,
      uptime: this.isRunning ? process.uptime() : 0,
    };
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
    
    console.log(`${color}[${timestamp}] [DEV-SERVER] [${levelUpper}]${reset} ${message}`);
  }
}

// CLI interface
if (import.meta.url === `file://${process.argv[1]}`) {
  const server = new DevServer({
    hotReloadPort: parseInt(process.env.HOT_RELOAD_PORT) || 3001,
    proxyPort: parseInt(process.env.PROXY_PORT) || 7001,
    host: process.env.DEV_HOST || 'localhost',
  });
  
  // Handle graceful shutdown
  process.on('SIGINT', async () => {
    console.log('\nReceived SIGINT, shutting down gracefully...');
    await server.stop();
    process.exit(0);
  });
  
  process.on('SIGTERM', async () => {
    console.log('\nReceived SIGTERM, shutting down gracefully...');
    await server.stop();
    process.exit(0);
  });
  
  // Handle uncaught exceptions
  process.on('uncaughtException', async (error) => {
    console.error('Uncaught Exception:', error);
    await server.stop();
    process.exit(1);
  });
  
  process.on('unhandledRejection', async (reason, promise) => {
    console.error('Unhandled Rejection at:', promise, 'reason:', reason);
    await server.stop();
    process.exit(1);
  });
  
  // Start the server
  server.start().catch(async (error) => {
    console.error('Failed to start development server:', error);
    await server.stop();
    process.exit(1);
  });
}

export default DevServer;