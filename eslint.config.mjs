import js from '@eslint/js';
import stylistic from '@stylistic/eslint-plugin-js';
import globals from 'globals';

export default [
  js.configs.recommended,
  {
    plugins: {
      '@stylistic/js': stylistic
    },
    languageOptions: {
      globals: {
        ...globals.browser,
        ...globals.node
      },
      ecmaVersion: 2022,
      sourceType: 'module'
    },
    rules: {
      // Relaxed rules for this project
      'no-unused-vars': 'warn',
      'no-console': 'off',
      '@stylistic/js/indent': ['error', 2],
      '@stylistic/js/quotes': ['error', 'single'],
      '@stylistic/js/semi': ['error', 'always']
    },
    ignores: [
      'node_modules/**',
      'vendor/**',
      'public/static/bundles/**',
      'cache/**',
      'tmp/**'
    ]
  }
];