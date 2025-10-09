#!/usr/bin/env node

import { createServer } from 'http';
import { WebSocketServer } from 'ws';
import chokidar from 'chokidar';
import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const rootDir = path.join(__dirname, '..');

/**
 * HotReloadServer - Development server with hot-reload functionality
 * 
 * Provides WebSocket-based hot-reload for CSS, JavaScript, and template changes
 * with browser-sync integration for live development.
 */
class HotReloadServer {
  constructor(options = {}) {
    this.rootDir = options.rootDir || rootDir;
    this.port = options.port || 3001;
    this.proxyPort = options.proxyPort || 7001;
    this.host = options.host || 'localhost';
    
    this.server = null;
    this.wss = null;
    this.watchers = [];
    this.clients = new Set();
    
    this.watchPaths = {
      css: path.join(this.rootDir, 'public', 'static', 'styles'),
      js: path.join(this.rootDir, 'public', 'static', 'bundles'),
      templates: path.join(this.rootDir, 'templates'),
      sass: path.join(this.rootDir, 'sass'),
      functions: path.join(this.rootDir, 'public', 'static', 'functions'),
    };
  }

  /**
   * Start the hot-reload server
   */
  async start() {
    this.log('Starting hot-reload server...');
    
    try {
      await this.createServer();
      await this.createWebSocketServer();
      await this.startFileWatching();
      
      this.log(`Hot-reload server started on http://${this.host}:${this.port}`);
      this.log(`Proxying to http://${this.host}:${this.proxyPort}`);
      this.log('Add this script to your HTML to enable hot-reload:');
      this.log(`<script src="http://${this.host}:${this.port}/hot-reload.js"></script>`);
      
      return true;
    } catch (error) {
      this.log(`Failed to start hot-reload server: ${error.message}`, 'error');
      return false;
    }
  }

  /**
   * Create HTTP server for serving hot-reload client script
   */
  async createServer() {
    this.server = createServer((req, res) => {
      if (req.url === '/hot-reload.js') {
        this.serveHotReloadScript(res);
      } else if (req.url === '/status') {
        this.serveStatus(res);
      } else {
        res.writeHead(404);
        res.end('Not Found');
      }
    });

    return new Promise((resolve, reject) => {
      this.server.listen(this.port, this.host, (error) => {
        if (error) {
          reject(error);
        } else {
          resolve();
        }
      });
    });
  }

  /**
   * Create WebSocket server for real-time communication
   */
  async createWebSocketServer() {
    this.wss = new WebSocketServer({ 
      server: this.server,
      path: '/ws'
    });

    this.wss.on('connection', (ws, req) => {
      this.clients.add(ws);
      this.log(`Client connected from ${req.socket.remoteAddress}`);
      
      // Send initial connection message
      ws.send(JSON.stringify({
        type: 'connected',
        message: 'Hot-reload server connected',
        timestamp: new Date().toISOString(),
      }));

      ws.on('close', () => {
        this.clients.delete(ws);
        this.log('Client disconnected');
      });

      ws.on('error', (error) => {
        this.log(`WebSocket error: ${error.message}`, 'error');
        this.clients.delete(ws);
      });
    });
  }

  /**
   * Start file watching for hot-reload
   */
  async startFileWatching() {
    // Watch CSS files
    if (fs.existsSync(this.watchPaths.css)) {
      const cssWatcher = chokidar.watch(
        path.join(this.watchPaths.css, '**/*.css'),
        { ignored: /node_modules/, persistent: true }
      );
      
      cssWatcher.on('change', (filePath) => {
        this.handleCssChange(filePath);
      });
      
      this.watchers.push(cssWatcher);
      this.log(`Watching CSS files: ${this.watchPaths.css}`);
    }

    // Watch JavaScript bundles
    if (fs.existsSync(this.watchPaths.js)) {
      const jsWatcher = chokidar.watch(
        path.join(this.watchPaths.js, '**/*.js'),
        { ignored: /node_modules/, persistent: true }
      );
      
      jsWatcher.on('change', (filePath) => {
        this.handleJsChange(filePath);
      });
      
      this.watchers.push(jsWatcher);
      this.log(`Watching JS bundles: ${this.watchPaths.js}`);
    }

    // Watch template files
    if (fs.existsSync(this.watchPaths.templates)) {
      const templateWatcher = chokidar.watch(
        path.join(this.watchPaths.templates, '**/*.twig'),
        { ignored: /node_modules/, persistent: true }
      );
      
      templateWatcher.on('change', (filePath) => {
        this.handleTemplateChange(filePath);
      });
      
      this.watchers.push(templateWatcher);
      this.log(`Watching templates: ${this.watchPaths.templates}`);
    }

    // Watch SCSS source files (for triggering rebuilds)
    if (fs.existsSync(this.watchPaths.sass)) {
      const sassWatcher = chokidar.watch(
        path.join(this.watchPaths.sass, '**/*.scss'),
        { ignored: /node_modules/, persistent: true }
      );
      
      sassWatcher.on('change', (filePath) => {
        this.handleSassChange(filePath);
      });
      
      this.watchers.push(sassWatcher);
      this.log(`Watching SCSS files: ${this.watchPaths.sass}`);
    }

    // Watch JavaScript source files (for triggering rebuilds)
    if (fs.existsSync(this.watchPaths.functions)) {
      const functionsWatcher = chokidar.watch(
        path.join(this.watchPaths.functions, '*.js'),
        { ignored: /node_modules/, persistent: true }
      );
      
      functionsWatcher.on('change', (filePath) => {
        this.handleJsFunctionChange(filePath);
      });
      
      this.watchers.push(functionsWatcher);
      this.log(`Watching JS functions: ${this.watchPaths.functions}`);
    }
  }

  /**
   * Handle CSS file changes
   */
  handleCssChange(filePath) {
    const relativePath = path.relative(this.rootDir, filePath);
    this.log(`CSS changed: ${relativePath}`);
    
    this.broadcast({
      type: 'css-change',
      file: relativePath,
      url: this.getStaticUrl(relativePath),
      timestamp: new Date().toISOString(),
    });
  }

  /**
   * Handle JavaScript bundle changes
   */
  handleJsChange(filePath) {
    const relativePath = path.relative(this.rootDir, filePath);
    this.log(`JS bundle changed: ${relativePath}`);
    
    this.broadcast({
      type: 'js-change',
      file: relativePath,
      url: this.getStaticUrl(relativePath),
      timestamp: new Date().toISOString(),
    });
  }

  /**
   * Handle template file changes
   */
  handleTemplateChange(filePath) {
    const relativePath = path.relative(this.rootDir, filePath);
    this.log(`Template changed: ${relativePath}`);
    
    // For template changes, we need to reload the page
    // since we can't hot-reload server-side templates
    this.broadcast({
      type: 'template-change',
      file: relativePath,
      action: 'reload',
      timestamp: new Date().toISOString(),
    });
    
    // Also trigger cache invalidation
    this.invalidateTemplateCache();
  }

  /**
   * Handle SCSS source file changes
   */
  handleSassChange(filePath) {
    const relativePath = path.relative(this.rootDir, filePath);
    this.log(`SCSS source changed: ${relativePath}`);
    
    // Trigger rebuild (this would be handled by the AssetBuilder)
    this.broadcast({
      type: 'sass-change',
      file: relativePath,
      action: 'rebuild',
      timestamp: new Date().toISOString(),
    });
  }

  /**
   * Handle JavaScript source file changes
   */
  handleJsFunctionChange(filePath) {
    const relativePath = path.relative(this.rootDir, filePath);
    this.log(`JS function changed: ${relativePath}`);
    
    // Trigger rebuild (this would be handled by the AssetBuilder)
    this.broadcast({
      type: 'js-function-change',
      file: relativePath,
      action: 'rebuild',
      timestamp: new Date().toISOString(),
    });
  }

  /**
   * Get static URL for a file
   */
  getStaticUrl(relativePath) {
    // Convert file path to URL path
    const urlPath = relativePath.replace(/\\/g, '/');
    
    if (urlPath.startsWith('public/static/')) {
      return '/' + urlPath.substring('public/'.length);
    }
    
    return '/' + urlPath;
  }

  /**
   * Broadcast message to all connected clients
   */
  broadcast(message) {
    const messageStr = JSON.stringify(message);
    
    this.clients.forEach((client) => {
      if (client.readyState === 1) { // WebSocket.OPEN
        try {
          client.send(messageStr);
        } catch (error) {
          this.log(`Error sending message to client: ${error.message}`, 'error');
          this.clients.delete(client);
        }
      }
    });
    
    this.log(`Broadcasted to ${this.clients.size} clients: ${message.type}`);
  }

  /**
   * Invalidate template cache
   */
  invalidateTemplateCache() {
    // This would integrate with the PHP application's cache system
    // For now, we just log the action
    this.log('Template cache invalidation requested');
    
    // In a real implementation, this might:
    // 1. Call a PHP script to clear Twig cache
    // 2. Touch a file that the PHP app watches
    // 3. Send a signal to the PHP-FPM process
  }

  /**
   * Serve hot-reload client script
   */
  serveHotReloadScript(res) {
    const script = this.generateHotReloadScript();
    
    res.writeHead(200, {
      'Content-Type': 'application/javascript',
      'Access-Control-Allow-Origin': '*',
      'Cache-Control': 'no-cache',
    });
    
    res.end(script);
  }

  /**
   * Serve status endpoint
   */
  serveStatus(res) {
    const status = {
      server: 'running',
      clients: this.clients.size,
      watchers: this.watchers.length,
      uptime: process.uptime(),
      memory: process.memoryUsage(),
      timestamp: new Date().toISOString(),
    };
    
    res.writeHead(200, {
      'Content-Type': 'application/json',
      'Access-Control-Allow-Origin': '*',
    });
    
    res.end(JSON.stringify(status, null, 2));
  }

  /**
   * Generate hot-reload client script
   */
  generateHotReloadScript() {
    return `
(function() {
  'use strict';
  
  console.log('[Hot Reload] Initializing...');
  
  const wsUrl = 'ws://${this.host}:${this.port}/ws';
  let ws = null;
  let reconnectAttempts = 0;
  const maxReconnectAttempts = 10;
  const reconnectDelay = 1000;
  
  function connect() {
    try {
      ws = new WebSocket(wsUrl);
      
      ws.onopen = function() {
        console.log('[Hot Reload] Connected to server');
        reconnectAttempts = 0;
      };
      
      ws.onmessage = function(event) {
        try {
          const message = JSON.parse(event.data);
          handleMessage(message);
        } catch (error) {
          console.error('[Hot Reload] Error parsing message:', error);
        }
      };
      
      ws.onclose = function() {
        console.log('[Hot Reload] Connection closed');
        attemptReconnect();
      };
      
      ws.onerror = function(error) {
        console.error('[Hot Reload] WebSocket error:', error);
      };
      
    } catch (error) {
      console.error('[Hot Reload] Connection error:', error);
      attemptReconnect();
    }
  }
  
  function attemptReconnect() {
    if (reconnectAttempts < maxReconnectAttempts) {
      reconnectAttempts++;
      console.log(\`[Hot Reload] Reconnecting... (\${reconnectAttempts}/\${maxReconnectAttempts})\`);
      setTimeout(connect, reconnectDelay * reconnectAttempts);
    } else {
      console.log('[Hot Reload] Max reconnection attempts reached');
    }
  }
  
  function handleMessage(message) {
    console.log('[Hot Reload] Received:', message.type);
    
    switch (message.type) {
      case 'connected':
        console.log('[Hot Reload] Server connection established');
        break;
        
      case 'css-change':
        reloadCSS(message.url);
        break;
        
      case 'js-change':
        reloadJS(message.url);
        break;
        
      case 'template-change':
        reloadPage();
        break;
        
      case 'sass-change':
        console.log('[Hot Reload] SCSS rebuild triggered');
        // CSS reload will be handled when the compiled CSS changes
        break;
        
      case 'js-function-change':
        console.log('[Hot Reload] JS rebuild triggered');
        // JS reload will be handled when the bundle changes
        break;
        
      default:
        console.log('[Hot Reload] Unknown message type:', message.type);
    }
  }
  
  function reloadCSS(url) {
    console.log('[Hot Reload] Reloading CSS:', url);
    
    const links = document.querySelectorAll('link[rel="stylesheet"]');
    
    for (const link of links) {
      if (link.href.includes(url.replace(/^\/static/, ''))) {
        const newLink = link.cloneNode();
        newLink.href = addCacheBuster(link.href);
        
        newLink.onload = function() {
          link.remove();
          console.log('[Hot Reload] CSS reloaded:', url);
        };
        
        link.parentNode.insertBefore(newLink, link.nextSibling);
        break;
      }
    }
  }
  
  function reloadJS(url) {
    console.log('[Hot Reload] Reloading JS:', url);
    
    // For JavaScript, we need to reload the page since we can't
    // hot-reload JavaScript modules safely
    reloadPage();
  }
  
  function reloadPage() {
    console.log('[Hot Reload] Reloading page...');
    window.location.reload();
  }
  
  function addCacheBuster(url) {
    const separator = url.includes('?') ? '&' : '?';
    return url + separator + '_t=' + Date.now();
  }
  
  // Initialize connection
  connect();
  
  // Expose API for debugging
  window.hotReload = {
    reconnect: connect,
    status: function() {
      return {
        connected: ws && ws.readyState === WebSocket.OPEN,
        reconnectAttempts: reconnectAttempts,
      };
    }
  };
  
})();
`;
  }

  /**
   * Stop the hot-reload server
   */
  async stop() {
    this.log('Stopping hot-reload server...');
    
    // Close all watchers
    for (const watcher of this.watchers) {
      await watcher.close();
    }
    this.watchers = [];
    
    // Close WebSocket connections
    if (this.wss) {
      this.wss.close();
    }
    
    // Close HTTP server
    if (this.server) {
      return new Promise((resolve) => {
        this.server.close(() => {
          this.log('Hot-reload server stopped');
          resolve();
        });
      });
    }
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
    
    console.log(`${color}[${timestamp}] [HOT-RELOAD] [${levelUpper}]${reset} ${message}`);
  }
}

// CLI interface
if (import.meta.url === `file://${process.argv[1]}`) {
  const server = new HotReloadServer({
    port: parseInt(process.env.HOT_RELOAD_PORT) || 3001,
    proxyPort: parseInt(process.env.PROXY_PORT) || 7001,
    host: process.env.HOT_RELOAD_HOST || 'localhost',
  });
  
  // Handle graceful shutdown
  process.on('SIGINT', async () => {
    await server.stop();
    process.exit(0);
  });
  
  process.on('SIGTERM', async () => {
    await server.stop();
    process.exit(0);
  });
  
  // Start the server
  server.start().catch((error) => {
    console.error('Failed to start hot-reload server:', error);
    process.exit(1);
  });
}

export default HotReloadServer;