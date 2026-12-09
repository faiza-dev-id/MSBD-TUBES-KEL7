\set ON_ERROR_STOP on
\pset pager off
\echo 'Database identity'
BEGIN READ ONLY;
SELECT current_database() AS database, session_user, current_user;

\echo 'Installed extension and owner'
SELECT extname, extversion, pg_get_userbyid(extowner) AS extension_owner
FROM pg_extension
WHERE extname = 'btree_gist';

\echo 'Extension member counts by catalog'
SELECT classid::regclass AS catalog, count(*) AS member_count
FROM pg_depend
WHERE refclassid = 'pg_extension'::regclass
  AND refobjid = (SELECT oid FROM pg_extension WHERE extname = 'btree_gist')
  AND deptype = 'e'
GROUP BY classid
ORDER BY classid::regclass::text;

\echo 'Direct dependents of extension members by catalog'
WITH extension_members AS (
    SELECT classid, objid, objsubid
    FROM pg_depend
    WHERE refclassid = 'pg_extension'::regclass
      AND refobjid = (SELECT oid FROM pg_extension WHERE extname = 'btree_gist')
      AND deptype = 'e'
)
SELECT d.classid::regclass AS dependent_catalog,
       count(DISTINCT (d.classid, d.objid, d.objsubid)) AS dependent_object_count
FROM extension_members AS member
JOIN pg_depend AS d
  ON d.refclassid = member.classid
 AND d.refobjid = member.objid
 AND d.refobjsubid = member.objsubid
WHERE d.deptype <> 'e'
GROUP BY d.classid
ORDER BY d.classid::regclass::text;

\echo 'Non-extension dependent objects by catalog'
WITH extension_members AS (
    SELECT classid, objid, objsubid
    FROM pg_depend
    WHERE refclassid = 'pg_extension'::regclass
      AND refobjid = (SELECT oid FROM pg_extension WHERE extname = 'btree_gist')
      AND deptype = 'e'
), dependent_objects AS (
    SELECT DISTINCT d.classid, d.objid, d.objsubid
    FROM extension_members AS member
    JOIN pg_depend AS d
      ON d.refclassid = member.classid
     AND d.refobjid = member.objid
     AND d.refobjsubid = member.objsubid
    WHERE d.deptype <> 'e'
      AND NOT EXISTS (
          SELECT 1
          FROM pg_depend AS extension_membership
          WHERE extension_membership.classid = d.classid
            AND extension_membership.objid = d.objid
            AND extension_membership.objsubid = d.objsubid
            AND extension_membership.refclassid = 'pg_extension'::regclass
            AND extension_membership.deptype = 'e'
      )
)
SELECT classid::regclass AS dependent_catalog, count(*) AS dependent_object_count
FROM dependent_objects
GROUP BY classid
ORDER BY classid::regclass::text;

\echo 'Non-extension dependent object names (first 200 rows)'
WITH extension_members AS (
    SELECT classid, objid, objsubid
    FROM pg_depend
    WHERE refclassid = 'pg_extension'::regclass
      AND refobjid = (SELECT oid FROM pg_extension WHERE extname = 'btree_gist')
      AND deptype = 'e'
), dependent_objects AS (
    SELECT DISTINCT d.classid, d.objid, d.objsubid, d.deptype
    FROM extension_members AS member
    JOIN pg_depend AS d
      ON d.refclassid = member.classid
     AND d.refobjid = member.objid
     AND d.refobjsubid = member.objsubid
    WHERE d.deptype <> 'e'
      AND NOT EXISTS (
          SELECT 1
          FROM pg_depend AS extension_membership
          WHERE extension_membership.classid = d.classid
            AND extension_membership.objid = d.objid
            AND extension_membership.objsubid = d.objsubid
            AND extension_membership.refclassid = 'pg_extension'::regclass
            AND extension_membership.deptype = 'e'
      )
)
SELECT pg_describe_object(classid, objid, objsubid) AS dependent_object, deptype
FROM dependent_objects
ORDER BY dependent_object
LIMIT 200;

\echo 'Direct dependent objects (first 100 rows)'
WITH extension_members AS (
    SELECT classid, objid, objsubid
    FROM pg_depend
    WHERE refclassid = 'pg_extension'::regclass
      AND refobjid = (SELECT oid FROM pg_extension WHERE extname = 'btree_gist')
      AND deptype = 'e'
)
SELECT pg_describe_object(d.classid, d.objid, d.objsubid) AS dependent_object,
       pg_describe_object(member.classid, member.objid, member.objsubid) AS extension_member,
       d.deptype
FROM extension_members AS member
JOIN pg_depend AS d
  ON d.refclassid = member.classid
 AND d.refobjid = member.objid
 AND d.refobjsubid = member.objsubid
WHERE d.deptype <> 'e'
ORDER BY dependent_object, extension_member
LIMIT 100;
ROLLBACK;
