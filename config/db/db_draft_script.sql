-- TO USE ONLY IN LOCALHOST

-- TO USE AS USER "postgres"
--DROP USER sviluppo_stage;
--CREATE USER sviluppo_stage WITH PASSWORD 'SofSvi_37' SUPERUSER LOGIN;

-- TO USE AS USER "sviluppo_stage"
--WRITE MANUALLY DROP DATABASE; f u
-- CREATE DATABASE sviluppo_stage;
-- \c sviluppo_stage

DROP TABLE IF EXISTS agencies CASCADE;
CREATE TABLE agencies (
  id BIGSERIAL PRIMARY KEY,
  name TEXT NOT NULL UNIQUE,
  description TEXT,
  ssid VARCHAR(11) NOT NULL UNIQUE,
  iva VARCHAR(11) NOT NULL UNIQUE,
  street_name TEXT NOT NULL,
  street_number TEXT NOT NULL,
  postal TEXT NOT NULL,
  city TEXT NOT NULL,
  nation TEXT NOT NULL,
  enabled BOOLEAN DEFAULT TRUE,
  storage_size BIGINT NOT NULL,
  storage_used BIGINT DEFAULT 0,
  storage_labeled BIGINT DEFAULT 0,
  created_at TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
  disabled_at TIMESTAMPTZ,

  CONSTRAINT check_agency_storage_size
    CHECK (storage_size >= 0),

  CONSTRAINT check_agency_storage_used
    CHECK (storage_used >= 0 AND storage_used <= storage_size),

  CONSTRAINT check_agency_storage_labeled
    CHECK (storage_labeled >= 0 AND storage_labeled <= storage_size)
);
COMMENT ON TABLE agencies IS 'Contains all registered agencies created by the superadmin.';
COMMENT ON COLUMN agencies.id IS 'Unique agency identifier.';
COMMENT ON COLUMN agencies.name IS 'Name of the agency.';
COMMENT ON COLUMN agencies.description IS 'Optional description of the agency.';
COMMENT ON COLUMN agencies.ssid IS 'Primary unique identifier for the agency.';
COMMENT ON COLUMN agencies.iva IS 'VAT number (secondary identifier).';
COMMENT ON COLUMN agencies.street_name IS 'Street name of the agency address.';
COMMENT ON COLUMN agencies.street_number IS 'Street number of the agency address.';
COMMENT ON COLUMN agencies.postal IS 'Postal code of the agency address.';
COMMENT ON COLUMN agencies.city IS 'City of the agency.';
COMMENT ON COLUMN agencies.nation IS 'Country of the agency.';
COMMENT ON COLUMN agencies.enabled IS 'TRUE if the agency and its related entities are active.';
COMMENT ON COLUMN agencies.storage_size IS 'Total allocated storage space (bytes).';
COMMENT ON COLUMN agencies.storage_used IS 'Currently used storage (bytes).';
COMMENT ON COLUMN agencies.storage_labeled IS 'Storage already distributed to groups/users (bytes).';
COMMENT ON COLUMN agencies.created_at IS 'Timestamp when the agency was created.';
COMMENT ON COLUMN agencies.disabled_at IS 'Timestamp when the agency was disabled.';

DROP TABLE IF EXISTS groups CASCADE;
CREATE TABLE groups (
  id BIGSERIAL PRIMARY KEY,
  name TEXT NOT NULL,
  description TEXT,
  tree TEXT,
  is_main BOOLEAN DEFAULT FALSE,
  enabled BOOLEAN DEFAULT TRUE,
  storage_size BIGINT NOT NULL,
  storage_used BIGINT DEFAULT 0,
  storage_labeled BIGINT DEFAULT 0,
  created_at TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
  disabled_at TIMESTAMPTZ,
  parent_id BIGINT NOT NULL,
  agency_id BIGINT NOT NULL,

  CONSTRAINT check_group_storage_size
    CHECK (storage_size >= 0),

  CONSTRAINT check_group_storage_used
    CHECK (storage_used >= 0 AND storage_used <= storage_size),

  CONSTRAINT check_group_storage_labeled
    CHECK (storage_labeled >= 0 AND storage_labeled <= storage_size)
);
COMMENT ON TABLE groups IS 'Contains all groups created within agencies.';
COMMENT ON COLUMN groups.id IS 'Unique group identifier.';
COMMENT ON COLUMN groups.name IS 'Name of the group.';
COMMENT ON COLUMN groups.description IS 'Optional description of the group.';
COMMENT ON COLUMN groups.tree IS 'Full groups structure up to the group.';
COMMENT ON COLUMN groups.is_main IS 'TRUE if the group and is a main group of teh agency';
COMMENT ON COLUMN groups.enabled IS 'TRUE if the group and its members are active.';
COMMENT ON COLUMN groups.storage_size IS 'Total allocated storage space (bytes).';
COMMENT ON COLUMN groups.storage_used IS 'Total used storage across subgroups and users.';
COMMENT ON COLUMN groups.storage_labeled IS 'Storage assigned to subgroups/users (bytes).';
COMMENT ON COLUMN groups.created_at IS 'Timestamp when the group was created.';
COMMENT ON COLUMN groups.disabled_at IS 'Timestamp when the group was disabled.';
COMMENT ON COLUMN groups.parent_id IS 'Parent group reference (NULL if root group).';
COMMENT ON COLUMN groups.agency_id IS 'Reference to the owning agency.';

DROP INDEX IF EXISTS idx_group_parent_id;
CREATE INDEX idx_group_parent_id ON groups(parent_id);
COMMENT ON INDEX idx_group_parent_id IS 'Index for fast lookup in groups';

DO $$
BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'role_type') THEN
    CREATE TYPE role_type AS ENUM ('superadmin', 'admin', 'user');
    COMMENT ON TYPE role_type IS 'Defines user access levels within the system.';
  END IF;
END$$;

DROP TABLE IF EXISTS users CASCADE;
CREATE TABLE users (
  id BIGSERIAL PRIMARY KEY,
  name TEXT NOT NULL,
  surname TEXT NOT NULL,
  ssid VARCHAR(16) NOT NULL UNIQUE,
  birth_date DATE,
  birth_city TEXT,
  birth_nation TEXT,
  stay_street_name TEXT,
  stay_street_number TEXT,
  stay_city TEXT,
  stay_postal TEXT,
  stay_region TEXT,
  stay_province TEXT,
  stay_nation TEXT,
  role role_type NOT NULL,
  username TEXT,
  email TEXT NOT NULL UNIQUE,
  phone TEXT,
  password TEXT,
  pin VARCHAR(6) NOT NULL,
  enabled BOOLEAN DEFAULT TRUE,
  storage_size BIGINT NOT NULL,
  storage_used BIGINT DEFAULT 0,
  storage_dynamic BOOLEAN DEFAULT FALSE,
  created_at TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
  disabled_at TIMESTAMPTZ,
  group_id BIGINT NOT NULL,
  agency_id BIGINT NOT NULL,
  interval_delete INT DEFAULT 1,

  CONSTRAINT check_user_storage_size
    CHECK (storage_size >= 0),

  CONSTRAINT check_user_storage_used
    CHECK (storage_used >= 0 AND storage_used <= storage_size)
);
COMMENT ON TABLE users IS 'Stores all registered users within the system.';
COMMENT ON COLUMN users.id IS 'Unique user identifier.';
COMMENT ON COLUMN users.name IS 'User first name.';
COMMENT ON COLUMN users.surname IS 'User last name.';
COMMENT ON COLUMN users.ssid IS 'National or organizational identifier.';
COMMENT ON COLUMN users.birth_date IS 'User birth date.';
COMMENT ON COLUMN users.birth_city IS 'Birth city.';
COMMENT ON COLUMN users.birth_nation IS 'Birth country.';
COMMENT ON COLUMN users.stay_street_name IS 'Residence street name.';
COMMENT ON COLUMN users.stay_street_number IS 'Residence street number.';
COMMENT ON COLUMN users.stay_city IS 'Residence city.';
COMMENT ON COLUMN users.stay_postal IS 'Postal code of residence.';
COMMENT ON COLUMN users.stay_region IS 'Region of residence.';
COMMENT ON COLUMN users.stay_province IS 'Province of residence.';
COMMENT ON COLUMN users.stay_nation IS 'Country of residence.';
COMMENT ON COLUMN users.role IS 'Access role: superadmin, admin, or user.';
COMMENT ON COLUMN users.username IS 'Username chosen by the user.';
COMMENT ON COLUMN users.email IS 'Unique email address.';
COMMENT ON COLUMN users.phone IS 'User phone number.';
COMMENT ON COLUMN users.password IS 'Hashed password.';
COMMENT ON COLUMN users.pin IS 'User PIN code (6 digits).';
COMMENT ON COLUMN users.enabled IS 'TRUE if user account is active.';
COMMENT ON COLUMN users.storage_size IS 'Allocated storage (bytes).';
COMMENT ON COLUMN users.storage_used IS 'Used storage (bytes).';
COMMENT ON COLUMN users.created_at IS 'Account creation timestamp.';
COMMENT ON COLUMN users.disabled_at IS 'Timestamp when account was disabled.';
COMMENT ON COLUMN users.group_id IS 'Reference to user`s group.';
COMMENT ON COLUMN users.agency_id IS 'Reference to user`s agency.';

DROP TABLE IF EXISTS old_passwords CASCADE;
CREATE TABLE old_passwords (
  id BIGSERIAL PRIMARY KEY,
  password TEXT NOT NULL,
  user_id BIGINT
);
COMMENT ON TABLE old_passwords IS 'Stores previous password hashes for reuse prevention.';
COMMENT ON COLUMN old_passwords.id IS 'Unique record identifier.';
COMMENT ON COLUMN old_passwords.password IS 'Previous password hash.';
COMMENT ON COLUMN old_passwords.user_id IS 'Reference to the user.';

DROP TABLE IF EXISTS tokens CASCADE;
CREATE TABLE tokens (
  user_id BIGINT PRIMARY KEY,
  token TEXT NOT NULL,
  created_at TIMESTAMPTZ
);
COMMENT ON TABLE tokens IS 'Stores temporary authentication tokens.';
COMMENT ON COLUMN tokens.user_id IS 'Associated user.';
COMMENT ON COLUMN tokens.token IS 'Authentication token.';
COMMENT ON COLUMN tokens.created_at IS 'Token creation timestamp.';

DROP TABLE IF EXISTS devices CASCADE;
CREATE TABLE devices (
  id BIGSERIAL PRIMARY KEY,
  name TEXT NOT NULL,
  description TEXT,
  deleted BOOLEAN DEFAULT FALSE,
  created_at TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
  deleted_at TIMESTAMPTZ,
  restored_at TIMESTAMPTZ,
  enabled BOOLEAN DEFAULT true,
  disabled_at TIMESTAMPTZ,
  user_id BIGINT NOT NULL
);
COMMENT ON TABLE devices IS 'Represents devices linked to users.';
COMMENT ON COLUMN devices.id IS 'Unique device identifier.';
COMMENT ON COLUMN devices.name IS 'Device name.';
COMMENT ON COLUMN devices.description IS 'Optional device description.';
COMMENT ON COLUMN devices.deleted IS 'TRUE if device marked deleted.';
COMMENT ON COLUMN devices.created_at IS 'Device registration timestamp.';
COMMENT ON COLUMN devices.deleted_at IS 'Device deletion timestamp.';
COMMENT ON COLUMN devices.restored_at IS 'Device restoration timestamp.';
COMMENT ON COLUMN devices.user_id IS 'Owner user ID.';

DROP TABLE IF EXISTS folders CASCADE;
CREATE TABLE folders (
  id BIGSERIAL PRIMARY KEY,
  name TEXT NOT NULL,
  path TEXT,
  is_root BOOLEAN DEFAULT FALSE,
  deleted BOOLEAN DEFAULT FALSE,
  created_at TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
  deleted_at TIMESTAMPTZ,
  restored_at TIMESTAMPTZ,
  parent_id BIGINT NOT NULL,
  device_id BIGINT NOT NULL,
  user_id BIGINT NOT NULL
);
COMMENT ON TABLE folders IS 'Represents folder hierarchy per device.';
COMMENT ON COLUMN folders.id IS 'Unique folder ID.';
COMMENT ON COLUMN folders.name IS 'Folder name.';
COMMENT ON COLUMN folders.path IS 'Folder full path';
COMMENT ON COLUMN folders.is_root IS 'TRUE if this folder is the device root.';
COMMENT ON COLUMN folders.deleted IS 'TRUE if deleted or in recycle bin.';
COMMENT ON COLUMN folders.created_at IS 'Creation timestamp.';
COMMENT ON COLUMN folders.deleted_at IS 'Deletion timestamp.';
COMMENT ON COLUMN folders.restored_at IS 'Restoration timestamp.';
COMMENT ON COLUMN folders.parent_id IS 'Parent folder reference (0 if root).';
COMMENT ON COLUMN folders.device_id IS 'Associated device.';
COMMENT ON COLUMN folders.user_id IS 'Folder owner.';

DROP INDEX IF EXISTS unique_folder_sup_name;
CREATE UNIQUE INDEX unique_folder_sup_name ON folders (parent_id, name) WHERE deleted = false;
COMMENT ON INDEX unique_folder_sup_name IS 'Index for unique parent folder to folder name only on non deleted folders';

DROP INDEX IF EXISTS idx_folder_parent_id;
CREATE INDEX idx_folder_parent_id ON folders(parent_id);
COMMENT ON INDEX idx_folder_parent_id IS 'Index for fast lookup in folders';

DROP TABLE IF EXISTS file_types CASCADE;
CREATE TABLE file_types (
  id SERIAL PRIMARY KEY,
  extension VARCHAR(15) NOT NULL UNIQUE,
  description TEXT,
  is_bigdata BOOLEAN DEFAULT FALSE,
  is_image BOOLEAN DEFAULT FALSE
);
COMMENT ON TABLE file_types IS 'Supported file types and categories.';
COMMENT ON COLUMN file_types.id IS 'File type identifier.';
COMMENT ON COLUMN file_types.extension IS 'Uppercase file extension.';
COMMENT ON COLUMN file_types.description IS 'Description of type.';
COMMENT ON COLUMN file_types.is_bigdata IS 'TRUE if relevant for big data.';
COMMENT ON COLUMN file_types.is_image IS 'TRUE if image type.';

DROP TABLE IF EXISTS files CASCADE;
CREATE TABLE files (
  id BIGSERIAL PRIMARY KEY,
  name TEXT NOT NULL,
  size BIGINT NOT NULL,
  parts INT NOT NULL,
  complete BOOLEAN DEFAULT FALSE,
  deleted BOOLEAN DEFAULT FALSE,
  uploaded_at TIMESTAMPTZ,
  created_at TIMESTAMPTZ NOT NULL,
  modified_at TIMESTAMPTZ NOT NULL,
  deleted_at TIMESTAMPTZ,
  restored_at TIMESTAMPTZ,
  is_bigdata BOOLEAN DEFAULT FALSE,
  is_image BOOLEAN DEFAULT FALSE,
  type_id INT NOT NULL,
  folder_id BIGINT NOT NULL,
  device_id BIGINT NOT NULL,
  user_id BIGINT NOT NULL,

  CONSTRAINT check_file_size
    CHECK (size > 0)
);
COMMENT ON TABLE files IS 'Stores all uploaded files metadata.';
COMMENT ON COLUMN files.id IS 'Unique file ID.';
COMMENT ON COLUMN files.name IS 'File name.';
COMMENT ON COLUMN files.size IS 'File size (bytes).';
COMMENT ON COLUMN files.parts IS 'Number of chunks composing the file.';
COMMENT ON COLUMN files.complete IS 'TRUE if complete.';
COMMENT ON COLUMN files.deleted IS 'TRUE if deleted.';
COMMENT ON COLUMN files.uploaded_at IS 'Upload completion timestamp.';
COMMENT ON COLUMN files.created_at IS 'Original creation date.';
COMMENT ON COLUMN files.modified_at IS 'Last modification date.';
COMMENT ON COLUMN files.deleted_at IS 'Deletion timestamp.';
COMMENT ON COLUMN files.restored_at IS 'Restoration timestamp.';
COMMENT ON COLUMN files.is_bigdata IS 'TRUE if big data type.';
COMMENT ON COLUMN files.is_image IS 'TRUE if image.';
COMMENT ON COLUMN files.type_id IS 'Reference to file_types.';
COMMENT ON COLUMN files.folder_id IS 'Parent folder reference.';
COMMENT ON COLUMN files.device_id IS 'Parent device reference.';
COMMENT ON COLUMN files.user_id IS 'File owner.';

DROP INDEX IF EXISTS unique_file_sup_name;
CREATE UNIQUE INDEX unique_file_sup_name ON files (folder_id, name) WHERE deleted = false;
COMMENT ON INDEX unique_file_sup_name IS 'Index for unique folder to file name only on non deleted files';

DROP TABLE IF EXISTS chunks CASCADE;
CREATE TABLE chunks (
  id BIGSERIAL PRIMARY KEY,
  hash VARCHAR(128) NOT NULL UNIQUE,
  size INT NOT NULL,

  CONSTRAINT check_chunk_size
    CHECK (size > 0)
);
COMMENT ON TABLE chunks IS 'Stores deduplicated binary chunks.';
COMMENT ON COLUMN chunks.id IS 'Chunk ID.';
COMMENT ON COLUMN chunks.hash IS 'SHA-512 hash of chunk.';
COMMENT ON COLUMN chunks.size IS 'Chunk size in bytes.';

DROP INDEX IF EXISTS idx_chunk_hash;
CREATE INDEX idx_chunk_hash ON chunks(hash);
COMMENT ON INDEX idx_chunk_hash IS 'Index for fast hash lookup in chunk deduplication.';

DROP TABLE IF EXISTS versions CASCADE;
CREATE TABLE versions (
  id BIGSERIAL PRIMARY KEY,
  size BIGINT NOT NULL,
  parts INT NOT NULL,
  complete BOOLEAN DEFAULT FALSE,
  uploaded_at TIMESTAMPTZ,
  modified_at TIMESTAMPTZ,
  file_id BIGINT NOT NULL
);
COMMENT ON TABLE versions IS 'Stores metadata for file versions (size, number of parts, and registration time).';
COMMENT ON COLUMN versions.id IS 'Unique identifier for the version record.';
COMMENT ON COLUMN versions.size IS 'Total size of the stored version in bytes.';
COMMENT ON COLUMN versions.parts IS 'Number of chunks or parts composing this version.';
COMMENT ON COLUMN versions.complete IS 'TRUE if complete.';
COMMENT ON COLUMN versions.uploaded_at IS 'Timestamp when this version was recorded.';
COMMENT ON COLUMN versions.modified_at IS 'Timestamp when the file was modified.';
COMMENT ON COLUMN versions.file_id IS 'Identifier of the file this version belongs to (FK to files.id).';

DROP TABLE IF EXISTS links CASCADE;
CREATE TABLE links (
  id BIGSERIAL PRIMARY KEY,
  chunk_id BIGINT NOT NULL,
  part INT NOT NULL,
  version_id BIGINT NOT NULL,
  file_id BIGINT NOT NULL,
  folder_id BIGINT NOT NULL,
  device_id BIGINT NOT NULL,
  user_id BIGINT NOT NULL,

  CONSTRAINT unique_chunk_position_data_per_file_version
    UNIQUE (chunk_id, part, version_id)
);
COMMENT ON TABLE links IS 'Associates file chunks with logical files.';
COMMENT ON COLUMN links.id IS 'Unique link ID.';
COMMENT ON COLUMN links.chunk_id IS 'Linked chunk.';
COMMENT ON COLUMN links.part IS 'Order number of chunk.';
COMMENT ON COLUMN links.version_id IS 'Linked file version.';
COMMENT ON COLUMN links.file_id IS 'Linked file.';
COMMENT ON COLUMN links.folder_id IS 'Parent folder.';
COMMENT ON COLUMN links.device_id IS 'Parent device.';
COMMENT ON COLUMN links.user_id IS 'Owner of the file.';

ALTER TABLE groups
  ADD CONSTRAINT fk_group_parent_id
  FOREIGN KEY (parent_id)
  REFERENCES groups(id);

ALTER TABLE groups
  ADD CONSTRAINT fk_group_agency_id
  FOREIGN KEY (agency_id)
  REFERENCES agencies(id);

ALTER TABLE users
  ADD CONSTRAINT fk_user_group_id
  FOREIGN KEY (group_id)
  REFERENCES groups(id);

ALTER TABLE users
  ADD CONSTRAINT fk_user_agency_id
  FOREIGN KEY (agency_id)
  REFERENCES agencies(id);

ALTER TABLE old_passwords
  ADD CONSTRAINT fk_old_passwords_user_id
  FOREIGN KEY (user_id)
  REFERENCES users(id);

ALTER TABLE tokens
  ADD CONSTRAINT fk_token_user_id
  FOREIGN KEY (user_id)
  REFERENCES users(id);

ALTER TABLE devices
  ADD CONSTRAINT fk_device_user_id
  FOREIGN KEY (user_id)
  REFERENCES users(id);

ALTER TABLE folders
  ADD CONSTRAINT fk_folder_parent_id
  FOREIGN KEY (parent_id)
  REFERENCES folders(id);

ALTER TABLE folders
  ADD CONSTRAINT fk_folder_device_id
  FOREIGN KEY (device_id)
  REFERENCES devices(id);

ALTER TABLE folders
  ADD CONSTRAINT fk_folder_user_id
  FOREIGN KEY (user_id)
  REFERENCES users(id);

ALTER TABLE files
  ADD CONSTRAINT fk_file_type_id
  FOREIGN KEY (type_id)
  REFERENCES file_types(id)
  ON UPDATE CASCADE;

ALTER TABLE files
  ADD CONSTRAINT fk_file_folder_id
  FOREIGN KEY (folder_id)
  REFERENCES folders(id);

ALTER TABLE files
  ADD CONSTRAINT fk_file_device_id
  FOREIGN KEY (device_id)
  REFERENCES devices(id);

ALTER TABLE files
  ADD CONSTRAINT fk_file_user_id
  FOREIGN KEY (user_id)
  REFERENCES users(id);

ALTER TABLE versions
  ADD CONSTRAINT fk_version_file_id
  FOREIGN KEY (file_id)
  REFERENCES files(id);

ALTER TABLE links
  ADD CONSTRAINT fk_link_chunk_id
  FOREIGN KEY (chunk_id)
  REFERENCES chunks(id);

ALTER TABLE links
  ADD CONSTRAINT fk_link_version_id
  FOREIGN KEY (version_id)
  REFERENCES versions(id);

ALTER TABLE links
  ADD CONSTRAINT fk_link_file_id
  FOREIGN KEY (file_id)
  REFERENCES files(id);

ALTER TABLE links
  ADD CONSTRAINT fk_link_folder_id
  FOREIGN KEY (folder_id)
  REFERENCES folders(id);

ALTER TABLE links
  ADD CONSTRAINT fk_link_device_id
  FOREIGN KEY (device_id)
  REFERENCES devices(id);
  
ALTER TABLE links
  ADD CONSTRAINT fk_link_user_id
  FOREIGN KEY (user_id)
  REFERENCES users(id);