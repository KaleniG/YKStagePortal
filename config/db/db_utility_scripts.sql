-- TO RESET THE AGENCY TREE
TRUNCATE folders CASCADE; ALTER SEQUENCE folders_id_seq RESTART WITH 1;
TRUNCATE devices CASCADE; ALTER SEQUENCE devices_id_seq RESTART WITH 1;
TRUNCATE users CASCADE; ALTER SEQUENCE users_id_seq RESTART WITH 1;
TRUNCATE groups CASCADE; ALTER SEQUENCE groups_id_seq RESTART WITH 1;
TRUNCATE agencies CASCADE; ALTER SEQUENCE agencies_id_seq RESTART WITH 1;

-- THE RIGHT ORDER TO DELETE ALL FILES
TRUNCATE links CASCADE; ALTER SEQUENCE links_id_seq RESTART WITH 1;
TRUNCATE versions CASCADE; ALTER SEQUENCE versions_id_seq RESTART WITH 1;
TRUNCATE chunks CASCADE; ALTER SEQUENCE chunks_id_seq RESTART WITH 1;
TRUNCATE files CASCADE; ALTER SEQUENCE files_id_seq RESTART WITH 1;

-- RESET ALL storage_used
UPDATE users SET storage_used = 0;
UPDATE groups SET storage_used = 0;
UPDATE agencies SET storage_used = 0;

-- FILE 1 UTIL
SELECT id, name, size, parts, complete, deleted, uploaded_at, modified_at, deleted_at, folder_id, device_id, user_id FROM files WHERE id = 1;
SELECT * FROM versions WHERE file_id = 1 ORDER BY id ASC;
SELECT links.version_id AS version, links.part, chunks.id AS chunk, links.id AS link, links.folder_id AS folder, links.device_id AS device, links.user_id AS user FROM chunks INNER JOIN links ON chunks.id = links.chunk_id WHERE links.file_id = 1 ORDER BY links.version_id ASC, links.part ASC;
SELECT DISTINCT ON (chunks.id) chunks.id AS chunk, chunks.hash AS hash, chunks.size AS size FROM chunks INNER JOIN links ON chunks.id = links.chunk_id WHERE links.file_id = 1 ORDER BY chunks.id ASC;

-- FOLDER 20 UTIL
SELECT
  (SELECT storage_used FROM users WHERE id = 6) AS user,
  (SELECT storage_used FROM groups WHERE id = 5) AS group_1,
  (SELECT storage_used FROM groups WHERE id = 4) AS group_2,
  (SELECT storage_used FROM groups WHERE id = 3) AS group_3,
  (SELECT storage_used FROM agencies WHERE id = 1) AS agency;