-- UNKNOWN FILE TYPE
INSERT INTO file_types (id, extension, description, is_bigdata, is_image) VALUES (0, 'unknown', 'N/A', FALSE,  FALSE);

-- SUPERAGENCY
INSERT INTO agencies 
  (id, name, description, ssid, iva, street_name, street_number, postal, city, nation, storage_size) 
VALUES 
  (0, 'superagency', 'N/A', '###########', '###########', 'N/A', 'N/A', 'N/A', 'N/A', 'N/A', 9223372036854775807);

-- SUPERGROUP
ALTER TABLE groups ALTER COLUMN parent_id DROP NOT NULL;
INSERT INTO groups (id, name, description, storage_size, agency_id, tree) VALUES (0, 'supergroup', 'N/A', 9223372036854775807, 0, '0');
UPDATE groups SET parent_id = 0 WHERE id = 0;
ALTER TABLE groups ALTER COLUMN parent_id SET NOT NULL;

-- SUPERADMIN
INSERT INTO users 
  (id, name, surname, username, password, ssid, role, email, pin, storage_size, group_id, agency_id) 
VALUES 
  (0, 'super', 'admin', 'samuele', '2A1DDC12748598D7E5163E0320F1A3607A8E88C8', '################', 
   'superadmin', 'super@gmail.com', '000000', 0, 0, 0);

-- SUPERDEVICE
INSERT INTO devices (id, name, user_id) VALUES (0, 'superdevice', 0);

-- SUPERFOLDER
ALTER TABLE folders ALTER COLUMN parent_id DROP NOT NULL;
INSERT INTO folders (id, name, device_id, user_id) VALUES (0, 'superfolder', 0, 0);
UPDATE folders SET parent_id = 0 WHERE id = 0;
ALTER TABLE folders ALTER COLUMN parent_id SET NOT NULL;