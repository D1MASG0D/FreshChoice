-- FreshChoice Seed Data (MariaDB / MySQL)
-- Default password for all 20 accounts: Password123!

USE freshchoice_db;

INSERT INTO store (name, address, min_staff) VALUES
('FreshChoice Flagship', 'Marktstraat 12, Eindhoven',   3),
('FreshChoice Noord',    'Woenselse Markt 45, Eindhoven', 2),
('FreshChoice Zuid',     'Stratumsedijk 88, Eindhoven',   2);

INSERT INTO user (store_id, role, first_name, last_name, email, phone_number, password_hash) VALUES
(1, 'manager',  'Emma',    'de Vries',    'emma.manager@freshchoice.nl',       '+31610000001', '$2y$10$LfhkjKMO1eB4Ig9sXGqWQ.LJxh35nK0547Hms1Swh1zZwj6DA9lF2'),
(1, 'employee', 'Lucas',   'Bakker',      'lucas@freshchoice.nl',              '+31610000002', '$2y$10$/drxUKB25QK.8dhd.MxaQ.egFS1vnFL4P4teGH0fjhdVNDtObt20u'),
(2, 'employee', 'Sophie',  'Jansen',      'sophie@freshchoice.nl',             '+31610000003', '$2y$10$K.iOuRkYWYNrF0CodLJmpu1ohymtXf/A/N0nPXhdw6XCeAzxNGG2G'),
(3, 'employee', 'Noah',    'Visser',      'noah@freshchoice.nl',               '+31610000004', '$2y$10$2GmfdhZ9/aJrkRTVJARxQeZeVVQWJQ85Xt9ve/jO2J4NhHmK.CoBK'),
(2, 'manager',  'Liam',    'van Dijk',    'liam.manager@freshchoice.nl',       '+31610000005', '$2y$10$2ji.pjMkjxPSdHWxXmmX9.n9jO/QLeTOONqotCU9WLUJEW9qumrmi'),
(3, 'manager',  'Mila',    'Smit',        'mila.manager@freshchoice.nl',       '+31610000006', '$2y$10$DdQMKUWp9qj/oArZpY1Dj.VvUpRAYRcpYyAtXTEaojcurBLfnwgpO'),
(1, 'employee', 'Ruben',   'Meijer',      'ruben.meijer@freshchoice.nl',       '+31610000007', '$2y$10$q0DRxywCPb9mfHT22dQt2Ox97kaSRMmSiIHvM4LVnx0x8jKrFvPRm'),
(1, 'employee', 'Eva',     'Mulder',      'eva.mulder@freshchoice.nl',         '+31610000008', '$2y$10$jz3wUZrHKKqs8KlbiTqjveArCG7Zwz3AI1ECDPfuePeOm7j.tGoSu'),
(1, 'employee', 'Thomas',  'de Boer',     'thomas.deboer@freshchoice.nl',      '+31610000009', '$2y$10$aQDBXPNiEKnQ0HuZMVG6puf0a1W2s6.ayk5yaMZr8BcVZ/RF5p4Ie'),
(1, 'employee', 'Julia',   'Bos',         'julia.bos@freshchoice.nl',          '+31610000010', '$2y$10$vHCo4oMcRXzbA/ANKPCE1uuJemqiZxw1aB./nzA21LUV4j6fSC6qK'),
(2, 'employee', 'Daan',    'Vos',         'daan.vos@freshchoice.nl',           '+31610000011', '$2y$10$VK/BNM/tPPK8ikjK1DGa/e/TeVnJrNoBAF39mOwUSDHaf9Vm1xO6S'),
(2, 'employee', 'Tess',    'Peters',      'tess.peters@freshchoice.nl',        '+31610000012', '$2y$10$CEttGyAfv2WGLD4J7.7sOe/ji6cvZpOfwx781BEqCLN.8wAH5DyHe'),
(2, 'employee', 'Sem',     'Hendriks',    'sem.hendriks@freshchoice.nl',       '+31610000013', '$2y$10$Mo6bkJm/D0YI1cyYcF6iX.0RZAGI0gfidnm1dOmVXCvpyr1rm68gm'),
(2, 'employee', 'Olivier', 'van Leeuwen', 'olivier.vanleeuwen@freshchoice.nl', '+31610000014', '$2y$10$tPPBSmYPBMwHpTOse4cAyeJq.mRvnj1AJwcKAXHrSMmI0ucuWO6ka'),
(3, 'employee', 'Lotte',   'Dekker',      'lotte.dekker@freshchoice.nl',       '+31610000015', '$2y$10$SxMffbGzN1UMcImG30XAr.Srn7gm57fyW1CZ6r/xRv2kqt.ymca7O'),
(3, 'employee', 'Bram',    'Brouwer',     'bram.brouwer@freshchoice.nl',       '+31610000016', '$2y$10$Cj0aUoa4Ip6eZ.CsWcORIOJkQkz1d/MG8WEXXLjVYYcMfryeCLX.6'),
(3, 'employee', 'Sara',    'Vermeer',     'sara.vermeer@freshchoice.nl',       '+31610000017', '$2y$10$OVlULpreDAK3UBF982UazOV6P9qa2Ca6fU999YiLN3K80gjKfMjxu'),
(3, 'employee', 'Finn',    'Koster',      'finn.koster@freshchoice.nl',        '+31610000018', '$2y$10$zG70twm/7j0DShblgQEH3ODECmGtd2pQNN8cdKYsIxkwnAHcywDu6'),
(3, 'employee', 'Noor',    'Hoekstra',    'noor.hoekstra@freshchoice.nl',      '+31610000019', '$2y$10$rXkPNaAFGvVloc.fKGnYDeSySJdXfEmQXTkJcFt/GUAkuI.Rx/2ri'),
(1, 'employee', 'Timo',    'Maas',        'timo.maas@freshchoice.nl',          '+31610000020', '$2y$10$.MG0BBTKlQkGXLO7l.LsbeqVTDzvg7QPvZeamNdPah.nPhOdvS3TW');

INSERT INTO shift (store_id, user_id, shift_date, start_time, end_time) VALUES
(1, 2,  '2026-11-26', '08:00:00', '16:00:00'),
(2, 3,  '2026-11-26', '12:00:00', '20:00:00'),
(3, 4,  '2026-11-27', '09:00:00', '17:00:00'),
(1, 7,  '2026-11-27', '13:00:00', '21:00:00'),
(2, 11, '2026-11-28', '08:00:00', '16:00:00'),
(3, 15, '2026-11-28', '10:00:00', '18:00:00');

INSERT INTO request (user_id, start_date, end_date, reason, status, reviewed_by) VALUES
(2,  '2026-12-01', '2026-12-03', 'Family trip',          'pending',  NULL),
(3,  '2026-12-08', '2026-12-10', 'University exam week', 'approved', 5),
(15, '2026-11-30', '2026-11-30', 'Medical appointment',  'rejected', 6);

INSERT INTO availability (user_id, weekday, start_time, end_time, status, reviewed_by) VALUES
(2,  1, '08:00:00', '18:00:00', 'approved', 1),
(3,  3, '12:00:00', '21:00:00', 'approved', 5),
(4,  5, '09:00:00', '17:00:00', 'pending',  NULL),
(11, 2, '10:00:00', '19:00:00', 'approved', 5);

INSERT INTO attendance (user_id, attendance_date, type, minutes_late, recorded_by) VALUES
(2,  '2026-11-24', 'present', 0,  1),
(3,  '2026-11-24', 'late',    15, 5),
(4,  '2026-11-24', 'sick',    0,  6),
(11, '2026-11-25', 'present', 0,  5);

INSERT INTO shift_post (shift_id, store_id, shift_date, start_time, end_time, posted_by, claimed_by, status) VALUES
(NULL, 1, '2026-11-29', '14:00:00', '21:00:00', 1, NULL, 'open'),
(2,    2, '2026-11-26', '12:00:00', '20:00:00', 3, 11,   'claimed'),
(NULL, 3, '2026-11-30', '09:00:00', '17:00:00', 6, NULL, 'open');

-- Additional approved availability slots across all 7 weekdays for Auto-Suggest & Auto-Fill Week
INSERT INTO availability (user_id, weekday, start_time, end_time, status, reviewed_by) VALUES
(2, 2, '09:00:00', '17:00:00', 'approved', 1),
(2, 3, '09:00:00', '20:00:00', 'approved', 1),
(2, 6, '07:00:00', '17:00:00', 'approved', 1),
(4, 4, '08:00:00', '18:00:00', 'approved', 1),
(4, 5, '08:00:00', '18:00:00', 'approved', 1),
(6, 1, '08:00:00', '18:00:00', 'approved', 1),
(6, 3, '08:00:00', '18:00:00', 'approved', 1),
(6, 5, '08:00:00', '18:00:00', 'approved', 1),
(6, 6, '09:00:00', '18:00:00', 'approved', 1),
(7, 2, '12:00:00', '21:00:00', 'approved', 1),
(7, 4, '08:00:00', '18:00:00', 'approved', 1),
(7, 7, '10:00:00', '19:00:00', 'approved', 1),
(11, 1, '12:00:00', '21:00:00', 'approved', 5),
(11, 2, '08:00:00', '18:00:00', 'approved', 5),
(11, 4, '08:00:00', '18:00:00', 'approved', 5),
(11, 6, '08:00:00', '18:00:00', 'approved', 5),
(12, 3, '12:00:00', '21:00:00', 'approved', 5),
(12, 4, '12:00:00', '21:00:00', 'approved', 5),
(12, 5, '10:00:00', '20:00:00', 'approved', 5),
(13, 1, '09:00:00', '18:00:00', 'approved', 5),
(13, 7, '10:00:00', '19:00:00', 'approved', 5),
(15, 1, '08:00:00', '18:00:00', 'approved', 10),
(15, 3, '08:00:00', '18:00:00', 'approved', 10),
(15, 5, '08:00:00', '18:00:00', 'approved', 10),
(16, 2, '08:00:00', '18:00:00', 'approved', 10),
(16, 4, '08:00:00', '18:00:00', 'approved', 10),
(16, 6, '08:00:00', '18:00:00', 'approved', 10),
(17, 1, '12:00:00', '21:00:00', 'approved', 10),
(17, 7, '09:00:00', '18:00:00', 'approved', 10),
(18, 2, '12:00:00', '21:00:00', 'approved', 10),
(18, 5, '12:00:00', '21:00:00', 'approved', 10),
(19, 4, '08:00:00', '18:00:00', 'approved', 10),
(20, 7, '09:00:00', '18:00:00', 'approved', 10);

-- Default store chat groups + Managers group
INSERT INTO chat_group (name, store_id) VALUES
('Flagship team', 1),
('Noord team', 2),
('Zuid team', 3),
('Managers', NULL);

-- Hourly rates for the salary page (managers are not scheduled)
UPDATE user SET hourly_rate = 22.00 WHERE role = 'manager';
UPDATE user SET hourly_rate = 15.25 WHERE user_id IN (2, 3, 4, 7, 11, 15);
UPDATE user SET hourly_rate = 13.50 WHERE user_id IN (10, 14, 19, 20);

-- More attendance so the statistics charts have something to show
INSERT INTO attendance (user_id, attendance_date, type, minutes_late, recorded_by) VALUES
(2,  '2026-11-03', 'late', 10,   1),
(2,  '2026-11-17', 'sick', NULL, 1),
(7,  '2026-11-10', 'late', 25,   1),
(7,  '2026-11-21', 'late', 5,    1),
(8,  '2026-11-12', 'sick', NULL, 1),
(9,  '2026-11-19', 'late', 15,   1),
(10, '2026-12-01', 'sick', NULL, 1),
(12, '2026-11-14', 'late', 20,   5),
(13, '2026-11-28', 'sick', NULL, 5),
(16, '2026-11-06', 'late', 30,   6),
(17, '2026-12-02', 'sick', NULL, 6);

-- A short private conversation
INSERT INTO message (user_id, receiver_id, body) VALUES
(2, 1, 'Hi Emma, can I swap my Saturday shift with Ruben?'),
(1, 2, 'Fine by me if Ruben agrees. Ask him in the group chat.');