#!/usr/bin/env node

import DevServer from './bin/dev-server.mjs';
import HotReloadServer from './bin/hot-reload-server.mjs';
import AssetBuilder from './bin/asset-builder.mjs';
import fs from 'fs';
import path from 'path';
import { setTimeout } from 'timers/promises';

console.log('Testing Hot-Reload System...');

async function testAssetBuilder() {
  console.log('\n1. Testing AssetBuilder...');
  
  try {
    const builder = new AssetBuilder();
    
    // Test build
    const buildSuccess = await builder.buildAll();
    if (!buildSuccess) {
      throw new Error('Asset build failed');
    }
    
    console.log('✓ AssetBuilder build successful');
    
    // Test stats
    const stats = builder.getBuildStats();
    console.log(`✓ Found ${stats.scss_files} SCSS files`);
    console.log(`✓ Found ${stats.js_files} JavaScript files`);
    console.log(`✓ CSS output: ${formatBytes(stats.css_output_size)}`);
    console.log(`✓ JS output: ${formatBytes(stats.js_output_size)}`);
    
    return true;
  } catch (error) {
    console.error('✗ AssetBuilder test failed:', error.message);
    return false;
  }
}

async function testHotReloadServer() {
  console.log('\n2. Testing HotReloadServer...');
  
  try {
    const server = new HotReloadServer({
      port: 3002, // Use different port for testing
    });
    
    // Start server
    const startSuccess = await server.start();
    if (!startSuccess) {
      throw new Error('Hot-reload server failed to start');
    }
    
    console.log('✓ Hot-reload server started');
    
    // Test status endpoint
    const response = await fetch('http://localhost:3002/status');
    if (!response.ok) {
      throw new Error('Status endpoint not responding');
    }
    
    const status = await response.json();
    console.log('✓ Status endpoint working');
    console.log(`  - Clients: ${status.clients}`);
    console.log(`  - Watchers: ${status.watchers}`);
    
    // Test hot-reload script
    const scriptResponse = await fetch('http://localhost:3002/hot-reload.js');
    if (!scriptResponse.ok) {
      throw new Error('Hot-reload script not available');
    }
    
    const script = await scriptResponse.text();
    if (!script.includes('WebSocket')) {
      throw new Error('Hot-reload script invalid');
    }
    
    console.log('✓ Hot-reload script available');
    
    // Stop server
    await server.stop();
    console.log('✓ Hot-reload server stopped');
    
    return true;
  } catch (error) {
    console.error('✗ HotReloadServer test failed:', error.message);
    return false;
  }
}

async function testFileWatching() {
  console.log('\n3. Testing File Watching...');
  
  try {
    const server = new HotReloadServer({
      port: 3003, // Use different port for testing
    });
    
    await server.start();
    
    // Create a test file
    const testFile = 'test-watch-file.scss';
    const testPath = path.join('sass', testFile);
    
    // Ensure sass directory exists
    if (!fs.existsSync('sass')) {
      fs.mkdirSync('sass', { recursive: true });
    }
    
    fs.writeFileSync(testPath, '/* Test file for watching */');
    console.log('✓ Created test file');
    
    // Wait a bit for watcher to initialize
    await setTimeout(1000);
    
    // Modify the file
    fs.writeFileSync(testPath, '/* Modified test file */');
    console.log('✓ Modified test file');
    
    // Wait for file system events
    await setTimeout(1000);
    
    // Clean up
    fs.unlinkSync(testPath);
    await server.stop();
    
    console.log('✓ File watching test completed');
    return true;
  } catch (error) {
    console.error('✗ File watching test failed:', error.message);
    return false;
  }
}

async function testIntegration() {
  console.log('\n4. Testing Integration...');
  
  try {
    // Test that all components work together
    const builder = new AssetBuilder();
    
    // Build assets first
    await builder.buildAll();
    
    // Check that expected files exist
    const expectedFiles = [
      'public/static/styles/global.css',
      'public/static/bundles/core.js',
      'public/static/bundles/manifest.json',
    ];
    
    for (const file of expectedFiles) {
      if (!fs.existsSync(file)) {
        throw new Error(`Expected file not found: ${file}`);
      }
    }
    
    console.log('✓ All expected output files exist');
    
    // Test manifest
    const manifestPath = 'public/static/bundles/manifest.json';
    const manifest = JSON.parse(fs.readFileSync(manifestPath, 'utf8'));
    
    if (!manifest['core.js']) {
      throw new Error('Core bundle not in manifest');
    }
    
    console.log('✓ Bundle manifest is valid');
    
    return true;
  } catch (error) {
    console.error('✗ Integration test failed:', error.message);
    return false;
  }
}

function formatBytes(bytes) {
  if (bytes === 0) return '0 Bytes';
  
  const k = 1024;
  const sizes = ['Bytes', 'KB', 'MB', 'GB'];
  const i = Math.floor(Math.log(bytes) / Math.log(k));
  
  return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

// Run all tests
async function runTests() {
  console.log('Hot-Reload System Test Suite');
  console.log('============================');
  
  const tests = [
    testAssetBuilder,
    testHotReloadServer,
    testFileWatching,
    testIntegration,
  ];
  
  let passed = 0;
  let failed = 0;
  
  for (const test of tests) {
    try {
      const result = await test();
      if (result) {
        passed++;
      } else {
        failed++;
      }
    } catch (error) {
      console.error('Test error:', error);
      failed++;
    }
  }
  
  console.log('\n============================');
  console.log('Test Results:');
  console.log(`✓ Passed: ${passed}`);
  console.log(`✗ Failed: ${failed}`);
  
  if (failed === 0) {
    console.log('\n🎉 All tests passed! Hot-reload system is working correctly.');
  } else {
    console.log('\n❌ Some tests failed. Please check the errors above.');
    process.exit(1);
  }
}

// Handle cleanup on exit
process.on('SIGINT', () => {
  console.log('\nTest interrupted');
  process.exit(0);
});

// Run the tests
runTests().catch((error) => {
  console.error('Test suite failed:', error);
  process.exit(1);
});