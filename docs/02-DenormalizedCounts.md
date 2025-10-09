# Denormalized Counts and Data Integrity

> **From:** Spine  
> **To:** Developers  
> **Date:** 2020-08-04  
> **Subject:** Orpheus Development Papers #2 - Denormalized Totals  
> **Version:** 1

## 📊 Overview

Gazelle uses **denormalized counts** to improve performance by precomputing and storing totals in parent tables. This avoids expensive `COUNT(*)` operations on large child tables every time a total is needed.

## 🔧 How It Works

The system maintains counts by:
- ✅ Starting from zero
- ✅ Incrementing (+1) when rows are inserted
- ✅ Decrementing (-1) when rows are deleted

## ⚠️ Common Issues

During development, counts can drift out of sync due to:
- 🐛 Bugs in new code
- 🔄 Direct database manipulation
- 💥 Failed transactions
- 🧪 Testing scenarios

## 🛠️ Fixing Denormalized Counts

### 🎨 Collages Artists

**Check for inconsistencies:**
```sql
SELECT c.ID, c.NumTorrents, COUNT(ca.CollageID) as actual_count
FROM collages_artists ca
INNER JOIN collages c ON (c.ID = ca.CollageID)
GROUP BY c.ID
HAVING c.NumTorrents != COUNT(ca.CollageID);
```

**Example output:**
```
+-----+-------------+--------------+
| ID  | NumTorrents | actual_count |
+-----+-------------+--------------+
| 101 |           3 |            4 |
| 104 |           5 |            3 |
+-----+-------------+--------------+
```

**Fix the counts:**
```sql
UPDATE collages c 
INNER JOIN (
    SELECT c.ID, COUNT(ca.CollageID) as correct_count
    FROM collages_artists ca
    INNER JOIN collages c ON (c.ID = ca.CollageID)
    GROUP BY c.ID
    HAVING c.NumTorrents != COUNT(ca.CollageID)
) FIX USING (ID)
SET c.NumTorrents = FIX.correct_count;
```

### 🎵 Collages Torrents

**Check for inconsistencies:**
```sql
SELECT c.ID, c.NumTorrents, COUNT(ct.CollageID) as actual_count
FROM collages_torrents ct
INNER JOIN collages c ON (c.ID = ct.CollageID)
GROUP BY c.ID
HAVING c.NumTorrents != COUNT(ct.CollageID);
```

**Fix the counts:**
```sql
UPDATE collages c 
INNER JOIN (
    SELECT c.ID, COUNT(ct.CollageID) as correct_count
    FROM collages_torrents ct
    INNER JOIN collages c ON (c.ID = ct.CollageID)
    GROUP BY c.ID
    HAVING c.NumTorrents != COUNT(ct.CollageID)
) FIX USING (ID)
SET c.NumTorrents = FIX.correct_count;
```

### 💬 Forum Topics

**Check for inconsistencies:**
```sql
SELECT ft.ID, ft.NumPosts, COUNT(fp.ID) as actual_count
FROM forums_posts fp
INNER JOIN forums_topics ft ON (ft.ID = fp.TopicID)
GROUP BY ft.ID
HAVING ft.NumPosts != COUNT(fp.ID);
```

**Fix the counts (exercise for the reader):**
```sql
-- TODO: Implement the UPDATE statement following the pattern above
UPDATE forums_topics ft 
INNER JOIN (
    SELECT ft.ID, COUNT(fp.ID) as correct_count
    FROM forums_posts fp
    INNER JOIN forums_topics ft ON (ft.ID = fp.TopicID)
    GROUP BY ft.ID
    HAVING ft.NumPosts != COUNT(fp.ID)
) FIX USING (ID)
SET ft.NumPosts = FIX.correct_count;
```

## 🔍 Finding Other Denormalized Counts

Use this query to discover all tables with denormalized count columns:

```sql
SELECT table_name, column_name
FROM information_schema.columns
WHERE table_schema = 'gazelle'
    AND column_name LIKE 'Num%'
ORDER BY table_name, column_name;
```

## 📋 Maintenance Checklist

- [ ] **Regular Audits**: Run consistency checks monthly
- [ ] **Development Testing**: Check counts after major changes
- [ ] **Monitoring**: Set up alerts for large discrepancies
- [ ] **Documentation**: Keep track of which tables use denormalized counts

## 🚀 Best Practices

1. **Always use transactions** when modifying parent/child relationships
2. **Test count updates** in development before deploying
3. **Create maintenance scripts** for regular consistency checks
4. **Monitor performance** - denormalized counts should improve query speed
5. **Document dependencies** between parent and child tables

## ⚡ Performance Benefits

| Operation | Without Denormalization | With Denormalization |
|-----------|------------------------|---------------------|
| Show collage count | `COUNT(*)` on large table | Simple `SELECT` |
| Forum topic posts | Join + aggregate | Direct column access |
| User statistics | Multiple complex queries | Cached values |

---

*Proper maintenance of denormalized counts ensures both data integrity and optimal performance in your Gazelle installation.*