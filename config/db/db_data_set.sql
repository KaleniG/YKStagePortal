-- COMMON FILETYPES
INSERT INTO file_types
  (extension, description, is_bigdata, is_image)
VALUES
  ('doc',     'Microsoft Word Document',                          TRUE,   FALSE),
  ('docx',    'Microsoft Word Open XML Document',                 TRUE,   FALSE),
  ('dot',     'Microsoft Word Template',                          TRUE,   FALSE),
  ('docm',    'Microsoft Word Macro-Enabled Document',            TRUE,   FALSE),
  ('rtf',     'Rich Text Format Document',                        TRUE,   FALSE),
  ('odt',     'OpenDocument Text Document',                       TRUE,   FALSE),
  ('txt',     'Plain Text File',                                  TRUE,   FALSE),
  ('md',      'Markdown Text File',                               TRUE,   FALSE),
  ('jpg',     'JPEG Image',                                       TRUE,   TRUE),
  ('jpeg',    'JPEG Image',                                       TRUE,   TRUE),
  ('png',     'Portable Network Graphics Image',                  TRUE,   TRUE),
  ('gif',     'Graphics Interchange Format Image',                FALSE,  TRUE),
  ('tiff',    'Tagged Image File Format',                         TRUE,   TRUE),
  ('bmp',     'Bitmap Image',                                     TRUE,   TRUE),
  ('pnm',     'Portable Any Map Image',                           TRUE,   TRUE),
  ('psd',     'Adobe Photoshop Document',                         FALSE,  TRUE),
  ('raw',     'Raw Image File',                                   FALSE,  TRUE),
  ('tif',     'Tagged Image File Format',                         FALSE,  TRUE),
  ('webp',    'WebP Image',                                       FALSE,  TRUE),
  ('pdfa',    'PDF/A Document',                                   TRUE,   FALSE),
  ('pdf',     'Portable Document Format',                         TRUE,   FALSE),
  ('xls',     'Microsoft Excel Spreadsheet',                      TRUE,   FALSE),
  ('xlsx',    'Microsoft Excel Open XML Spreadsheet',             TRUE,   FALSE),
  ('csv',     'Comma-Separated Values File',                      TRUE,   FALSE),
  ('xlsm',    'Microsoft Excel Macro-Enabled Spreadsheet',        TRUE,   FALSE),
  ('xlsb',    'Microsoft Excel Binary Spreadsheet',               TRUE,   FALSE),
  ('ods',     'OpenDocument Spreadsheet',                         TRUE,   FALSE),
  ('tsv',     'Tab-Separated Values File',                        TRUE,   FALSE),
  ('ppt',     'Microsoft PowerPoint Presentation',                TRUE,   FALSE),
  ('pptx',    'Microsoft PowerPoint Open XML Presentation',       TRUE,   FALSE),
  ('pptm',    'Microsoft PowerPoint Macro-Enabled Presentation',  TRUE,   FALSE),
  ('pps',     'Microsoft PowerPoint Slide Show',                  TRUE,   FALSE),
  ('ppsx',    'Microsoft PowerPoint Open XML Slide Show',         TRUE,   FALSE),
  ('ppsm',    'Microsoft PowerPoint Macro-Enabled Slide Show',    TRUE,   FALSE),
  ('odp',     'OpenDocument Presentation',                        TRUE,   FALSE),
  ('msg',     'Microsoft Outlook Email Message',                  TRUE,   FALSE),
  ('eml',     'Email Message File',                               TRUE,   FALSE),
  ('emlx',    'Apple Mail Email Message',                         TRUE,   FALSE),
  ('pst',     'Microsoft Outlook Personal Storage Table',         TRUE,   FALSE),
  ('ost',     'Microsoft Outlook Offline Storage Table',          TRUE,   FALSE),
  ('epub',    'Electronic Publication eBook',                     TRUE,   FALSE),
  ('chm',     'Compiled HTML Help File',                          TRUE,   FALSE),
  ('xml',     'Extensible Markup Language File',                  TRUE,   FALSE),
  ('html',    'HyperText Markup Language File',                   TRUE,   FALSE),
  ('xhtml',   'Extensible HyperText Markup Language File',        TRUE,   FALSE),
  ('mhtml',   'MIME Encapsulation of Aggregate HTML Document',    TRUE,   FALSE),
  ('htm',     'HyperText Markup Language File',                   TRUE,   FALSE),
  ('css',     'Cascading Style Sheets File',                      TRUE,   FALSE),
  ('mpg',     'MPEG Video File',                                  TRUE,   FALSE),
  ('mpeg',    'MPEG Video File',                                  TRUE,   FALSE),
  ('wmv',     'Windows Media Video File',                         TRUE,   FALSE),
  ('mkv',     'Matroska Video File',                              TRUE,   FALSE),
  ('flv',     'Flash Video File',                                 TRUE,   FALSE),
  ('mpg4',    'MPEG-4 Video File',                                TRUE,   FALSE),
  ('zipx',    'Extended Zip File',                                TRUE,   FALSE),
  ('zip',     'Zipped File Archive',                              TRUE,   FALSE),
  ('rar',     'WinRAR Compressed Archive',                        TRUE,   FALSE),
  ('7z',      '7-Zip Compressed File',                            TRUE,   FALSE),
  ('mp3',     'MPEG Layer 3 Audio File',                          TRUE,   FALSE),
  ('wav',     'Waveform Audio File Format',                       TRUE,   FALSE),
  ('flac',    'Free Lossless Audio Codec',                        TRUE,   FALSE),
  ('mp4',     'MPEG-4 Video File',                                TRUE,   FALSE),
  ('mov',     'Apple QuickTime Movie',                            TRUE,   FALSE),
  ('avi',     'Audio Video Interleave File',                      TRUE,   FALSE),
  ('json',    'JavaScript Object Notation File',                  TRUE,   FALSE),
  ('yaml',    'YAML Aint Markup Language File',                   TRUE,   FALSE),
  ('js',      'JavaScript File',                                  TRUE,   FALSE),
  ('py',      'Python Script File',                               TRUE,   FALSE),
  ('java',    'Java Source Code File',                            TRUE,   FALSE),
  ('c',       'C Source Code File',                               TRUE,   FALSE),
  ('cpp',     'C++ Source Code File',                             TRUE,   FALSE),
  ('cs',      'C# Source Code File',                              TRUE,   FALSE),
  ('rb',      'Ruby Script File',                                 TRUE,   FALSE),
  ('php',     'PHP Script File',                                  TRUE,   FALSE),
  ('go',      'Go Source Code File',                              TRUE,   FALSE),
  ('ts',      'TypeScript File',                                  TRUE,   FALSE),
  ('swift',   'Swift Source Code File',                           TRUE,   FALSE),
  ('kt',      'Kotlin Source Code File',                          TRUE,   FALSE),
  ('shp',     'ESRI Shapefile',                                   TRUE,   FALSE),
  ('geojson', 'GeoJSON File',                                     TRUE,   FALSE),
  ('gdb',     'Geodatabase File',                                 TRUE,   FALSE),
  ('db',      'Generic Database File',                            TRUE,   FALSE),
  ('sqlite',  'SQLite Database File',                             TRUE,   FALSE),
  ('dat',     'Generic Data File',                                TRUE,   FALSE),
  ('exe',     'Windows Executable File',                          FALSE,  FALSE),
  ('dll',     'Dynamic Link Library',                             FALSE,  FALSE),
  ('app',     'macOS Application Bundle',                         FALSE,  FALSE),
  ('iso',     'Disc Image File (ISO)',                            TRUE,   FALSE),
  ('sh',      'Linux/Unix Shell Script',                          TRUE,   FALSE),
  ('bat',     'Windows Batch File',                               TRUE,   FALSE),
  ('ini',     'Initialization/Configuration File',                FALSE,  FALSE),
  ('log',     'Log File',                                         TRUE,   FALSE),
  ('sql',     'SQL Script File',                                  TRUE,   FALSE),
  ('svg',     'Scalable Vector Graphics File',                    TRUE,   TRUE),
  ('ai',      'Adobe Illustrator Document',                       FALSE,  TRUE),
  ('eps',     'Encapsulated PostScript File',                     FALSE,  TRUE),
  ('dxf',     'Drawing Exchange Format File',                     TRUE,   FALSE),
  ('dwg',     'AutoCAD Drawing Database File',                    TRUE,   FALSE),
  ('step',    'STEP 3D Model File',                               TRUE,   FALSE),
  ('mat',     'MATLAB Data File',                                 TRUE,   FALSE),
  ('h5',      'Hierarchical Data Format File, Version 5',         TRUE,   FALSE),
  ('hdf',     'Hierarchical Data Format File',                    TRUE,   FALSE),
  ('fits',    'Flexible Image Transport System File (Astronomy)', TRUE,   TRUE),
  ('r',       'R Script File',                                    TRUE,   FALSE),
  ('sas',     'SAS Data File',                                    TRUE,   FALSE),
  ('wasm',    'WebAssembly Binary Module',                        TRUE,   FALSE),
  ('scss',    'Sass Style Sheet File',                            TRUE,   FALSE);

-- TEST AGENCIES
INSERT INTO agencies 
  (name, description, ssid, iva, street_name, street_number, postal, city, nation, storage_size, storage_labeled)
VALUES
  ('Babylon Cloud', 'Azienda informatica a Roma', '12708911008', '12708911008', 
   'Via Tor Pagnotta', '86', '00143', 'Roma', 'Italy', 1099511627776, 274877906944),
  ('DataNova', 'Servizi cloud e data center',  '19302711007', '19302711007', 
   'Via Tiburtina', '220', '00131', 'Roma', 'Italy', 1099511627776, 300000000000);

-- TEST GROUPS
INSERT INTO groups 
  (name, description, storage_size, storage_labeled, parent_id, agency_id, is_main, tree)
VALUES
  ('Sviluppo',          'Team di sviluppo software',                83751862272, 66035122176, 0, 1, true, '0,1'),
  ('Zodiac',            'Progetto interno sperimentale',            41875931136, 31406948352, 1, 1, false, '0,1,2'),

  ('Customer Service',  'Assistenza clienti e ticket',              83751862272, 62813896704, 0, 1, true, '0,3'),
  ('Reinassance',       'Ricerca e sviluppo AI',                    31406948352, 20937965568, 3, 1, false, '0,3,4'),
  ('RA1',               'Sottogruppo sperimentale di Reinassance',  10468982784, 10468982784, 4, 1, false, '0,3,4,5'),

  ('Infrastructure',    'Team di gestione infrastruttura',          96312908800, 72234681600, 0, 2, true, '0,6'),
  ('Networking',        'Team di rete e sicurezza',                 24078227200, 24078227200, 6, 2, false, '0,6,7'),
  ('Storage',           'Team di gestione storage',                 24078227200, 18058670400, 6, 2, false, '0,6,8'),

  ('Research',          'Team di ricerca e innovazione',            96312908800, 72234681600, 0, 2, true, '0,9'),
  ('AI Division',       'Sottogruppo di ricerca IA',                48156454400, 36117340800, 9, 2, false, '0,9,10');

-- TEST USERS
INSERT INTO users 
  (name, surname, ssid, birth_date, birth_city, birth_nation, 
   stay_street_name, stay_street_number, stay_city, stay_postal, stay_region, stay_province, stay_nation,
   role, username, email, phone, pin, storage_size, group_id, agency_id)
VALUES
  -- Gruppo 1 - BabylonCloud
  ('Renato', 'De Vivo', 'DVVRNT85A15H501X', '1985-01-15', 'Roma', 'Italy',
   'Via Nomentana', '120', 'Tivoli', '00019', 'Lazio', 'Roma', 'Italy',
   'user', 'renatodevivo', 'renato.devivo@babyloncloud.it', '+393337777111', '111303', 107374182400, 0, 1),
  ('Giulia', 'Rossi', 'RSSGLI90A01H501U', '1990-01-01', 'Roma', 'Italy',
   'Via Appia Nuova', '12', 'Frascati', '00044', 'Lazio', 'Roma', 'Italy',
   'admin', 'giuliarossi', 'giulia.rossi@babyloncloud.it', '+393331234567', '123456', 10468982784, 1, 1),
  ('Marco', 'Verdi', 'VRDMRC88C12F205N', '1988-03-12', 'Milano', 'Italy',
   'Corso Buenos Aires', '22', 'Legnano', '20025', 'Lombardia', 'Milano', 'Italy',
   'admin', 'marcoverdi', 'marco.verdi@babyloncloud.it', '+393334567890', '654321', 15703474176, 2, 1),
  ('Elena', 'Bianchi', 'BNCLNE95E05H501R', '1995-05-05', 'Torino', 'Italy',
   'Via Po', '30', 'Moncalieri', '10024', 'Piemonte', 'Torino', 'Italy',
   'admin', 'elenabianchi', 'elena.bianchi@babyloncloud.it', '+393337778899', '111222', 15703474176, 3, 1),
  ('Luca', 'Neri', 'NRILCU92B10F205K', '1992-02-10', 'Roma', 'Italy',
   'Via Laurentina', '54', 'Pomezia', '00071', 'Lazio', 'Roma', 'Italy',
   'admin', 'lucaneri', 'luca.neri@babyloncloud.it', '+393338889900', '333444', 5234491392, 4, 1),
  ('Sara', 'Fontana', 'FNTSSR97D12H501S', '1997-04-12', 'Napoli', 'Italy',
   'Via Toledo', '87', 'Pozzuoli', '80078', 'Campania', 'Napoli', 'Italy',
   'admin', 'sarafontana', 'sara.fontana@datanova.it', '+393339990011', '555666', 5234491392, 5, 1),
  ('Martina', 'Leoni', 'LNMRTN94H21H501N', '1994-08-21', 'Milano', 'Italy',
   'Viale Zara', '78', 'Cernusco sul Naviglio', '20063', 'Lombardia', 'Milano', 'Italy',
   'user', 'martinaleoni', 'martina.leoni@babyloncloud.it', '+393341112233', '777888', 15703474176, 2, 1),
  ('Fabio', 'Conti', 'CNTFBA90E30H501N', '1990-05-30', 'Torino', 'Italy',
   'Corso Vittorio', '33', 'Chieri', '10023', 'Piemonte', 'Torino', 'Italy',
   'user', 'fabioconti', 'fabio.conti@babyloncloud.it', '+393342223344', '888999', 15703474176, 3, 1),
  ('Chiara', 'Marini', 'MRNCHR93C10H501M', '1993-03-10', 'Firenze', 'Italy',
   'Via Roma', '10', 'Sesto Fiorentino', '50019', 'Toscana', 'Firenze', 'Italy',
   'user', 'chiaramarini', 'chiara.marini@babyloncloud.it', '+393343334455', '999000', 5234491392, 4, 1),
  ('Giorgio', 'Rinaldi', 'RNLGGR98A01H501J', '1998-01-01', 'Napoli', 'Italy',
   'Via Toledo', '102', 'Nola', '80035', 'Campania', 'Napoli', 'Italy',
   'user', 'giorgiorinaldi', 'giorgio.rinaldi@babyloncloud.it', '+393344445566', '000111', 5234491392, 5, 1),

  -- Gruppo 2 - DataNova
  ('Samuel', 'Rocco', 'RCCSML85A15H501R', '1985-01-15', 'Roma', 'Italy',
   'Via Nomentana', '120', 'Grottaferrata', '00046', 'Lazio', 'Roma', 'Italy',
   'user', 'samuelrocco', 'samuel.rocco@datanova.it', '+393337777111', '111333', 107374182400, 0, 2),
  ('Davide', 'Ricci', 'RCCDVA82T14H501P', '1982-12-14', 'Roma', 'Italy',
   'Via Nomentana', '120', 'Ariccia', '00040', 'Lazio', 'Roma', 'Italy',
   'admin', 'davidericci', 'davide.ricci@datanova.it', '+393337777111', '111334', 12039113600, 6, 2),
  ('Paola', 'Gentile', 'GNTPLA90C22H501K', '1990-03-22', 'Bologna', 'Italy',
   'Via Marconi', '45', 'San Lazzaro di Savena', '40068', 'Emilia-Romagna', 'Bologna', 'Italy',
   'admin', 'paolagentile', 'paola.gentile@datanova.it', '+393338888222', '222444', 12039113600, 7, 2),
  ('Matteo', 'Santini', 'SNTMTT92D10H501G', '1992-04-10', 'Milano', 'Italy',
   'Via Lambrate', '33', 'Pioltello', '20096', 'Lombardia', 'Milano', 'Italy',
   'admin', 'matteosantini', 'matteo.santini@datanova.it', '+393339999333', '333555', 9029335200, 8, 2),
  ('Lucia', 'Ferri', 'FRRLCA95E02H501K', '1995-05-02', 'Roma', 'Italy',
   'Via Prenestina', '9', 'Guidonia Montecelio', '00012', 'Lazio', 'Roma', 'Italy',
   'admin', 'luciaferri', 'lucia.ferri@datanova.it', '+393330001111', '444666', 12039113600, 9, 2),
  ('Stefano', 'Carli', 'CRLSTF94H21H501X', '1994-08-21', 'Milano', 'Italy',
   'Viale Monza', '78', 'Gorgonzola', '20064', 'Lombardia', 'Milano', 'Italy',
   'user', 'stefanocarli', 'stefano.carli@datanova.it', '+393346667788', '767888', 12039113600, 7, 2),
  ('Claudia', 'Romano', 'RMNCLD90E30H501Z', '1990-05-30', 'Torino', 'Italy',
   'Corso Francia', '33', 'Pinerolo', '10064', 'Piemonte', 'Torino', 'Italy',
   'user', 'claudiaromano', 'claudia.romano@datanova.it', '+393347778899', '888099', 9029335200, 8, 2),
  ('Alessio', 'Serra', 'SRRALS93C10H501G', '1993-03-10', 'Firenze', 'Italy',
   'Via Verdi', '10', 'Scandicci', '50018', 'Toscana', 'Firenze', 'Italy',
   'user', 'alessioserra', 'alessio.serra@datanova.it', '+393348889900', '909000', 12039113600, 9, 2),
  ('Valentina', 'Moretti', 'MRTVLN98A01H501H', '1998-01-01', 'Napoli', 'Italy',
   'Via Chiaia', '102', 'San Giorgio a Cremano', '80046', 'Campania', 'Napoli', 'Italy',
   'user', 'valentinamoretti', 'valentina.moretti@datanova.it', '+393349990011', '100111', 18058670400, 10, 2);

INSERT INTO users 
  (name, surname, username, password, ssid, role, email, pin, storage_size, group_id, agency_id) 
VALUES 
  ('Gado', 'Cafko', 'cafko', '99EF5B58717BB6F9B39CA6A710E6A0BE31F54E3F', 'GDOCFK32L20N853K', 
   'user', 'cafko@gmail.com', '111111', 12884901888, 1, 1),
  ('Rinaldi', 'Icaro', 'icaro', 'F2FAC0EA3C93D4C98136AFAF2664EFBCD3F2941D', 'RNIICO82E27IRMTC',
  'admin', 'icaro@gmail.com', '222222', 12884901888, 1, 1);

-- TEST DEVICES
INSERT INTO devices (name, description, user_id)
VALUES
  -- Gruppo 1 - BabylonCloud
  ('HP Envy 15',         'Laptop aziendale di Renato',        1),
  ('iPhone 12',          'Telefono personale di Renato',      1),

  ('MacBook Air',        'Notebook di Giulia',                2),
  ('iPhone 14 Pro',      'Telefono personale di Giulia',      2),

  ('Dell XPS 15',        'Laptop personale di Marco',         3),

  ('HP Spectre',         'Notebook di Elena',                 4),
  ('iPhone 13',          'Telefono aziendale di Elena',       4),

  ('Samsung Galaxy S21', 'Telefono personale di Luca',        5),

  ('MacBook Pro',        'Laptop aziendale di Sara',          6),
  ('iPhone SE',          'Telefono personale di Sara',        6),

  ('Dell Latitude',      'Laptop personale di Martina',       7),
  ('Xiaomi 12',          'Telefono Android di Martina',       7),

  ('Pixel 6',            'Telefono personale di Fabio',       8),

  ('Acer Swift',         'Notebook aziendale di Chiara',      9),
  ('iPhone 12 Mini',     'Telefono personale di Chiara',      9),

  ('Dell Inspiron',      'PC aziendale di Giorgio',           10),
  ('Samsung A52',        'Telefono personale di Giorgio',     10),

  -- Gruppo 2 - DataNova
  ('Samsung S22 Ultra',  'Telefono personale di Samuel',      11),

  ('ThinkPad P14',       'Laptop aziendale di Davide',        12),

  ('Dell XPS 13',        'Notebook personale di Paola',       13),
  ('iPhone 13 Pro',      'Telefono personale di Paola',       13),

  ('HP Pavilion',        'Laptop aziendale di Matteo',        14),
  ('iPhone 14',          'Telefono di Matteo',                14),

  ('Pixel 6a',           'Telefono Android di Lucia',         15),

  ('Samsung S22 Ultra',  'Telefono personale di Stefano',     16),

  ('Mac Mini',           'Desktop aziendale di Claudia',      17),
  ('iPhone SE',          'Telefono personale di Claudia',     17),

  ('Lenovo IdeaPad',     'Laptop aziendale di Alessio',       18),
  ('Samsung Galaxy A54', 'Telefono personale di Alessio',     18),

  ('HP EliteBook',       'Notebook aziendale di Valentina',   19),
  ('iPhone 12',          'Telefono aziendale di Valentina',   19),

  ('Lenovo IdeaPad',     'Laptop aziendale di Gado',          20),

  ('HP EliteBook',       'Notebook aziendale di Rinaldo',     21);
    
INSERT INTO folders (name, is_root, parent_id, device_id, user_id)
VALUES
  -- Gruppo 1 - BabylonCloud
  -- Renato (user_id 1, devices 1–2)
  ('root_renato_laptop',  TRUE,  0,  1,  1),
  ('Documents',           FALSE, 1,  1,  1),
  ('root_renato_phone',   TRUE,  0,  2,  1),
  ('Photos',              FALSE, 3,  2,  1),

  -- Giulia (user_id 2, devices 3–4)
  ('root_giulia_laptop',  TRUE,  0,  3,  2),
  ('Work',                FALSE, 5,  3,  2),
  ('root_giulia_phone',   TRUE,  0,  4,  2),
  ('Pictures',            FALSE, 7,  4,  2),

  -- Marco (user_id 3, device 5)
  ('root_marco_laptop',   TRUE,  0,  5,  3),
  ('Projects',            FALSE, 9,  5,  3),

  -- Elena (user_id 4, devices 6–7)
  ('root_elena_laptop',   TRUE,  0,  6,  4),
  ('Docs',                FALSE, 11, 6,  4),
  ('root_elena_phone',    TRUE,  0,  7,  4),
  ('Backups',             FALSE, 13, 7,  4),

  -- Luca (user_id 5, device 8)
  ('root_luca_phone',     TRUE,  0,  8,  5),
  ('Photos',              FALSE, 15, 8,  5),

  -- Sara (user_id 6, devices 9–10)
  ('root_sara_laptop',    TRUE,  0,  9,  6),
  ('Reports',             FALSE, 17, 9,  6),
  ('root_sara_phone',     TRUE,  0,  10, 6),
  ('Personal',            FALSE, 19, 10, 6),
  ('Travel',              FALSE, 20, 10, 6),
  ('CameraUploads',       FALSE, 19, 10, 6),

  -- Martina (user_id 7, devices 11–12)
  ('root_martina_laptop', TRUE,  0,  11, 7),
  ('Invoices',            FALSE, 23, 11, 7),
  ('root_martina_phone',  TRUE,  0,  12, 7),
  ('Pictures',            FALSE, 25, 12, 7),

  -- Fabio (user_id 8, device 13)
  ('root_fabio_phone',    TRUE,  0,  13, 8),
  ('Documents',           FALSE, 27, 13, 8),

  -- Chiara (user_id 9, devices 14–15)
  ('root_chiara_laptop',  TRUE,  0,  14, 9),
  ('Work',                FALSE, 29, 14, 9),
  ('root_chiara_phone',   TRUE,  0,  15, 9),
  ('Gallery',             FALSE, 31, 15, 9),

  -- Giorgio (user_id 10, devices 16–17)
  ('root_giorgio_pc',     TRUE,  0,  16, 10),
  ('Archives',            FALSE, 33, 16, 10),
  ('root_giorgio_phone',  TRUE,  0,  17, 10),
  ('Downloads',           FALSE, 35, 17, 10),

  -- Gruppo 2 - DataNova
  -- Samuel (user_id 11, device 18)
  ('root_samuel_phone',   TRUE,  0,  18, 11),
  ('Photos',              FALSE, 37, 18, 11),

  -- Davide (user_id 12, device 19)
  ('root_davide_laptop',  TRUE,  0,  19, 12),
  ('Projects',            FALSE, 39, 19, 12),

  -- Paola (user_id 13, devices 20–21)
  ('root_paola_laptop',   TRUE,  0,  20, 13),
  ('Reports',             FALSE, 41, 20, 13),
  ('root_paola_phone',    TRUE,  0,  21, 13),
  ('Configs',             FALSE, 43, 21, 13),

  -- Matteo (user_id 14, devices 22–23)
  ('root_matteo_laptop',  TRUE,  0,  22, 14),
  ('Meetings',            FALSE, 45, 22, 14),
  ('root_matteo_phone',   TRUE,  0,  23, 14),
  ('Notes',               FALSE, 47, 23, 14),

  -- Lucia (user_id 15, device 24)
  ('root_lucia_phone',    TRUE,  0,  24, 15),
  ('Photos',              FALSE, 49, 24, 15),

  -- Stefano (user_id 16, device 25)
  ('root_stefano_phone',  TRUE,  0,  25, 16),
  ('Datasets',            FALSE, 51, 25, 16),

  -- Claudia (user_id 17, devices 26–27)
  ('root_claudia_pc',     TRUE,  0,  26, 17),
  ('Ideas',               FALSE, 53, 26, 17),
  ('root_claudia_phone',  TRUE,  0,  27, 17),
  ('Notes',               FALSE, 55, 27, 17),

  -- Alessio (user_id 18, devices 28–29)
  ('root_alessio_pc',     TRUE,  0,  28, 18),
  ('Docs',                FALSE, 57, 28, 18),
  ('root_alessio_phone',  TRUE,  0,  29, 18),
  ('Pictures',            FALSE, 59, 29, 18),

  -- Valentina (user_id 19, devices 30–31)
  ('root_valentina_pc',   TRUE,  0,  30, 19),
  ('Logs',                FALSE, 61, 30, 19),
  ('root_valentina_phone',TRUE,  0,  31, 19),
  ('Configs',             FALSE, 63, 31, 19);


INSERT INTO folders (name, is_root, path, parent_id, device_id, user_id)
VALUES
  -- Gado (user_id 20, device 32)
  ('root_gado_laptop',    TRUE, '0/65', 0, 32, 20),
  ('Secret',              FALSE, '0/65/66', 65, 32, 20),

  -- Rinaldo (user_id 21, device 33)
  ('root_rinaldo_pc',     TRUE, '0/67', 0,  33, 21),
  ('Logs',                FALSE, '0/67/68', 67, 33, 21);