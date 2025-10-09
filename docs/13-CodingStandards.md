# 📋 Gazelle Coding Standards

> **Status:** Work in Progress  
> **Last Updated:** 2024  
> **Applies To:** All Gazelle/Orpheus development

## 📖 Overview

This document defines the coding standards for the Gazelle project. Following these standards ensures:
- ✅ **Consistency** across the codebase
- ✅ **Readability** for all developers
- ✅ **Maintainability** over time
- ✅ **Quality** through automated linting

> **Note:** Existing code may not follow these standards yet. This document represents the target state for all new code and refactoring efforts.

## 📑 Table of Contents

1. [🔍 Linting](#-linting)
2. [📄 File Formatting](#-file-formatting)
3. [🎨 Code Styling](#-code-styling)
4. [🏷️ Naming Conventions](#️-naming-conventions)
5. [💬 Comments](#-comments)
6. [🖥️ User Interface](#️-user-interface)
7. [📝 Examples](#-examples)

---

## 🔍 Linting

Automated linting helps ensure adherence to these standards:

```bash
# Lint PHP code
make lint-php

# Lint CSS/SCSS code  
make lint-css

# Run all linting
make lint
```

> **Auto-run:** Linting runs automatically on commit via git hooks.

---

## 📄 File Formatting

### ✅ Indentation
- **Always use spaces** (never tabs)
- **4 spaces** per indentation level

### ✅ Encoding & Line Endings
- **UTF-8 encoding** for all files
- **Unix-style line endings** (LF only)
- **Files must end** with a newline character

### ✅ File Names
- **No spaces** in PHP, CSS, or JavaScript filenames
- Use `kebab-case` or `snake_case` for consistency

### 🛠️ Tools
```bash
# Convert Windows line endings to Unix
dos2unix filename.php
```

---

## 🎨 Code Styling

### 🐘 PHP & JavaScript

#### Braces & Control Structures
```php
// ✅ Correct - K&R style with space before brace
if ($condition) {
    doSomething();
} elseif ($otherCondition) {
    doSomethingElse();
} else {
    doDefault();
}

// ✅ Functions - opening brace on same line
function myFunction($param1, $param2) {
    return $param1 + $param2;
}
```

#### PHP Specific Rules
- ❌ **No closing `?>`** tags in PHP files
- ✅ **Use `<?php`** (never short tags `<?`)
- ✅ **Use `[]`** instead of `array()`
- ✅ **Use `elseif`** (not `else if`)
- ✅ **Always use braces** even for single statements

#### Modern PHP Syntax
```php
// ✅ Use modern PHP features (7.3+)
$data = [
    'name' => 'John',
    'age' => 30,
    'active' => true, // trailing comma allowed
];

// ✅ Multi-line function calls
$result = someFunction(
    anotherFunc(1, 2, 3),
    yetAnotherFunc(4, 5, 6),
);
```

#### JavaScript Variables
```javascript
// ✅ Always use var for variable declarations
var userName = 'john_doe';
var isActive = true;
```

### 🎨 CSS/SCSS

```css
/* ✅ Property formatting with spaces and semicolons */
.my-class {
    property: value;
    another-property: another-value;
}

/* ✅ Multiple selectors on separate lines */
.selector-one,
.selector-two,
.selector-three {
    display: block;
    margin: 0;
}
```

### 🗄️ SQL

#### Formatting Rules
```sql
-- ✅ Keywords in UPPERCASE, proper indentation
SELECT u.username, u.email, p.title
FROM users AS u
INNER JOIN posts AS p ON (p.user_id = u.id)
WHERE u.active = 1
    AND p.published = 1
ORDER BY p.created_at DESC
LIMIT 10;
```

#### Key Requirements
- ✅ **UPPERCASE keywords** (`SELECT`, `FROM`, `WHERE`)
- ✅ **lowercase functions** (`count()`, `sum()`, `now()`)
- ✅ **Always use placeholders** for external inputs
- ✅ **Table aliases required** (even single-table queries)
- ✅ **Parenthesized joins**: `ON (condition)`
- ✅ **Use `!=`** (not `<>`) for "not equal"

---

## 🏷️ Naming Conventions

### 📝 Functions
| Language | Convention | Example |
|----------|------------|---------|
| PHP | `camelCase` | `getUserById()` |
| JavaScript | `camelCase` | `handleClick()` |

### 📦 Variables
| Language/Scope | Convention | Example |
|----------------|------------|---------|
| PHP | `camelCase` | `$userName` |
| JavaScript (global) | `camelCase` | `currentUser` |
| JavaScript (local) | `snake_case` | `user_name` |

### 🏗️ Classes & Constants
| Type | Convention | Example |
|------|------------|---------|
| PHP Classes | `PascalCase` | `UserManager` |
| PHP Class Constants | `PascalCase` | `DefaultTimeout` |
| PHP Global Constants | `ALL_CAPS` | `SITE_NAME` |
| PHP Built-ins | `lowercase` | `true`, `false`, `null` |

### 🗄️ Database Names
| Type | Convention | Example |
|------|------------|---------|
| Tables | `snake_case` (singular) | `user`, `forum_post` |
| Legacy Columns | `PascalCase` | `UserID`, `Username` |
| New Columns | `snake_case` | `user_id`, `created_at` |
| Primary Keys | `{table}_id` | `user_id`, `post_id` |

#### 🚫 Database Restrictions
- ❌ **No zero dates** (`0000-00-00`)
- ❌ **No numeric enums** (`'0'`, `'1'`, `'2'`)
- ✅ **Use descriptive enum values** (`'active'`, `'inactive'`)

---

## 💬 Comments

### 📝 Comment Styles
```php
/*
 * Multi-line comments use C89 style
 * 
 * Explain complex logic here
 */

// Single-line comments use C99 style
$result = calculateComplexValue(); // Explain why this is needed
```

### ✅ Good Comments
- **Explain WHY**, not what
- **Document complex algorithms**
- **Clarify business logic**
- **Note important assumptions**

---

## 🖥️ User Interface

### 📝 Text Standards
- ✅ **Sentence case** for buttons and headings
- ✅ **Use `brackets` CSS class** for text buttons
- ✅ **Follow Microsoft UI guidelines** for familiar interfaces

### 🔗 Useful Resources
- [Button Guidelines](http://msdn.microsoft.com/en-us/library/windows/desktop/aa511452.aspx)
- [Text Input Guidelines](http://msdn.microsoft.com/en-us/library/windows/desktop/aa511453.aspx)
- [List Controls](http://msdn.microsoft.com/en-us/library/windows/desktop/aa511488.aspx)
- [Dialog Boxes](http://msdn.microsoft.com/en-us/library/windows/desktop/aa511494.aspx)

---

## 📝 Examples

### 🐘 PHP Examples

```php
<?php
// ✅ Proper conditional structure
if ($foo >= 0) {
    $someString = "this is a string $diffString with more text";
} elseif ($foo == 0) {
    // Handle zero case
    processZero();
} else {
    // Handle negative case
    processNegative();
}

// ✅ Function definition
function worksMagic($foo, $bar) {
    return $foo * $bar;
}

// ✅ Ternary operator with spaces
echo ($foo == true ? 'foo is true' : 'foo is false');

/*
 * ✅ Good multi-line comment
 * 
 * Explains the purpose and any important details
 */

// ✅ Good single-line comment
$result = complexCalculation(); // Explain why this is needed
```

### 🎨 CSS Examples

```css
/* ✅ Inline styles (when necessary) */
<a href="foobar.php" style="font-weight: bold;">link text</a>

/* ✅ Class definition */
.spellcheck {
    margin: 10px 0;
    font-size: 1.25em;
    font-weight: bold;
}

/* ✅ Multiple selectors */
.linkbox .brackets:before,
.linkbox .brackets:after,
.top10_quantity_links .brackets:before,
.top10_quantity_links .brackets:after {
    color: #757575;
}
```

### 🗄️ SQL Examples

```sql
-- ✅ Complex SELECT with proper formatting
SELECT
    r.ID, e.EditionID, r.Title, r.Year, r.CatalogueNumber,
    l.Name AS Label, r.LabelID, r.Image, r.MusicBrainzID
FROM releases AS r
INNER JOIN editions AS e ON (e.ReleaseID = r.ID)
LEFT JOIN labels AS l ON (l.ID = r.LabelID)
WHERE r.ID IN (?, ?, ?)
ORDER BY e.EditionID, r.Year ASC;

-- ✅ Complex JOIN with proper indentation
SELECT c.ID, c.Subject, cu.Unread, cu.Sticky,
    cu.ForwardedTo, cu2.UserID, cu.ReceivedDate AS Date
FROM pm_conversations AS c
LEFT JOIN pm_conversations_users AS cu
    ON (cu.ConvID = c.ID AND cu.UserID = ?)
LEFT JOIN pm_conversations_users AS cu2
    ON (cu2.ConvID = c.ID AND cu2.UserID != ? AND cu2.ForwardedTo = 0)
LEFT JOIN users_main AS um ON (um.ID = cu2.UserID)
WHERE um.Username LIKE ?
    AND cu.InInbox = '1'
GROUP BY c.ID
ORDER BY cu.Sticky, Date DESC
LIMIT 25;
```

---

## 🎯 Enforcement

### ✅ For New Code
- **All new code** must follow these standards
- **Code reviews** will check for compliance
- **Automated linting** prevents non-compliant commits

### 🔄 For Existing Code
- **Refactor gradually** when touching existing files
- **Don't mix** style changes with functional changes
- **Focus on consistency** within each file

---

*Following these standards helps maintain a high-quality, consistent codebase that's easy for all developers to work with.*