# MySQL Roles and Security Configuration

> **From:** Spine  
> **To:** Developers  
> **Date:** 2024-12-07  
> **Subject:** Orpheus Development Papers #1 - MySQL Roles  
> **Version:** 3

## 🔒 Overview

The default Gazelle installation defines a single MySQL role with full privileges used for everything: the website, Ocelot tracker, and Sphinx search. This creates a significant security risk - if any system is compromised through SQL injection, attackers could drop tables or even the entire database.

**Orpheus uses a secure role-based approach** where each component has dedicated roles with strict minimum privileges.

## 🎯 Security Benefits

- ✅ **Principle of Least Privilege**: Each role has only necessary permissions
- ✅ **Isolation**: Compromise of one component doesn't affect others  
- ✅ **Audit Trail**: Clear separation of responsibilities
- ✅ **Defense in Depth**: Multiple layers of security

## 👥 Required Roles

You should define creative names for the following roles:

| Role | Purpose | Example Name | Description |
|------|---------|--------------|-------------|
| **Admin** | Database migrations | `adm` | Non-privileged user for running Phinx migrations |
| **Sphinx** | Search indexing | `spx` | Search engine database access |
| **Tracker** | BitTorrent tracking | `trk` | Ocelot tracker operations |
| **Website** | Web application | `www` | Main website database operations |

## 🔧 Configuration Files

These MySQL roles should be configured with **different passwords** in:

- `/etc/sphinxsearch/sphinx.conf`
- `/var/www/gazelle/lib/override.config.php`  
- `/var/www/ocelot/ocelot.conf`

> **Note:** In production, roles should have specific IP addresses instead of `localhost`

## 📋 SQL Grants

### 🛠️ Admin User (Migrations)
```sql
-- Grants for admin user (phinx migrations)
GRANT ALTER, CREATE, DELETE, DROP, INSERT, SELECT, UPDATE 
ON `gazelle`.* TO 'adm'@'localhost';
```

### 🔍 Sphinx Search Engine
```sql
-- Grants for sphinx search indexing
GRANT DELETE, INSERT, SELECT ON `gazelle`.`sphinx_index_last_pos` TO 'spx'@'localhost';
GRANT DELETE, SELECT ON `gazelle`.`sphinx_delta` TO 'spx'@'localhost';
GRANT DROP, INSERT, SELECT ON `gazelle`.`sphinx_a` TO 'spx'@'localhost';
GRANT DROP, INSERT, SELECT ON `gazelle`.`sphinx_t` TO 'spx'@'localhost';
GRANT DROP, INSERT, SELECT ON `gazelle`.`sphinx_tg` TO 'spx'@'localhost';
GRANT SELECT ON `gazelle`.`artists_alias` TO 'spx'@'localhost';
GRANT SELECT ON `gazelle`.`log` TO 'spx'@'localhost';
GRANT SELECT ON `gazelle`.`tags` TO 'spx'@'localhost';
GRANT SELECT ON `gazelle`.`torrents_artists` TO 'spx'@'localhost';
GRANT SELECT ON `gazelle`.`torrents_group` TO 'spx'@'localhost';
GRANT SELECT ON `gazelle`.`torrents_leech_stats` TO 'spx'@'localhost';
GRANT SELECT ON `gazelle`.`torrents` TO 'spx'@'localhost';
```

### 🎯 Tracker (Ocelot)
```sql
-- Grants for BitTorrent tracker
GRANT DELETE, INSERT, SELECT, UPDATE ON `gazelle`.`torrents_leech_stats` TO 'trk'@'localhost';
GRANT DELETE, INSERT, SELECT, UPDATE ON `gazelle`.`users_leech_stats` TO 'trk'@'localhost';
GRANT INSERT, SELECT, UPDATE ON `gazelle`.`xbt_files_users` TO 'trk'@'localhost';
GRANT INSERT ON `gazelle`.`xbt_snatched` TO 'trk'@'localhost';
GRANT INSERT, SELECT, UPDATE ON `gazelle`.`users_freeleeches` TO 'trk'@'localhost';
GRANT INSERT, SELECT, UPDATE ON `gazelle`.`users_main` TO 'trk'@'localhost';
```

### 🌐 Website Application
```sql
-- Grants for main website
GRANT CREATE TEMPORARY TABLES, DELETE, INSERT, SELECT, UPDATE 
ON `gazelle`.* TO 'www'@'localhost';

GRANT DROP ON `gazelle`.`drives` TO 'www'@'localhost';

-- Function permissions
GRANT EXECUTE ON FUNCTION `gazelle`.`binomial_ci` TO 'www'@'localhost';
GRANT EXECUTE ON FUNCTION `gazelle`.`bonus_accrual` TO 'www'@'localhost';
GRANT EXECUTE ON FUNCTION `gazelle`.`category_bonus_accrual` TO 'www'@'localhost';
GRANT EXECUTE ON FUNCTION `gazelle`.`future_bonus_accrual` TO 'www'@'localhost';

-- Performance monitoring
GRANT SELECT ON `sys`.`schema_unused_indexes` TO 'www'@'localhost';
GRANT SELECT ON `performance_schema`.`table_io_waits_summary_by_index_usage` TO 'www'@'localhost';
GRANT SELECT ON `performance_schema`.`table_io_waits_summary_by_table` TO 'www'@'localhost';
GRANT SELECT ON `sys`.`schema_redundant_indexes` TO 'www'@'localhost';
GRANT SELECT ON `sys`.`x$schema_flattened_keys` TO 'www'@'localhost';
```

## 🚀 Implementation Steps

1. **Create the roles** with strong, unique passwords
2. **Update configuration files** with the new credentials
3. **Test each component** to ensure proper access
4. **Remove the old privileged user** once everything works
5. **Document the passwords** securely (password manager)

## ⚠️ Important Notes

- **Never use the same password** for multiple roles
- **Use IP restrictions** in production environments
- **Regularly audit permissions** and remove unused grants
- **Monitor failed login attempts** for security breaches

---

*This configuration significantly improves the security posture of your Gazelle installation by implementing proper access controls and privilege separation.*