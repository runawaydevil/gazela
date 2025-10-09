#!/usr/bin/env node

import AssetBuilder from './bin/asset-builder.mjs';
import fs from 'fs';
import path from 'path';

console.log('Testing Node.js AssetBuilder...');

try {
    // Test with development configuration
    const builder = new AssetBuilder({
        rootDir: process.cwd(),
    });

    console.log('✓ AssetBuilder initialized successfully');

    // Test build process
    const buildSuccess = await builder.buildAll();
    if (buildSuccess) {
        console.log('✓ Build process completed successfully');
    } else {
        throw new Error('Build process failed');
    }

    // Test statistics
    const stats = builder.getBuildStats();
    console.log('✓ Statistics gathered:');
    console.log(`  - SCSS Files: ${stats.scss_files}`);
    console.log(`  - JS Files: ${stats.js_files}`);
    console.log(`  - CSS Output Size: ${formatBytes(stats.css_output_size)}`);
    console.log(`  - JS Output Size: ${formatBytes(stats.js_output_size)}`);
    
    if (Object.keys(stats.bundles).length > 0) {
        console.log('  - Bundles created:');
        for (const [bundle, info] of Object.entries(stats.bundles)) {
            console.log(`    - ${bundle}: ${info.size_formatted}`);
        }
    }

    // Verify output files exist
    const expectedFiles = [
        'public/static/styles/global.css',
        'public/static/bundles/core.js',
        'public/static/bundles/manifest.json',
    ];

    for (const file of expectedFiles) {
        if (fs.existsSync(file)) {
            console.log(`✓ Output file exists: ${file}`);
        } else {
            console.log(`⚠ Output file missing: ${file}`);
        }
    }

    console.log('\nNode.js AssetBuilder test completed successfully!');

} catch (error) {
    console.error('✗ Test failed:', error.message);
    process.exit(1);
}

function formatBytes(bytes) {
    if (bytes === 0) return '0 Bytes';
    
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}