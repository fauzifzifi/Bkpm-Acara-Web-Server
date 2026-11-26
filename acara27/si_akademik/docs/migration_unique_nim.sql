-- Jalankan sekali di db_workshop sebelum retest TC03 / TC11.
-- Tanpa ini, duplikat NIM tidak akan ditolak database (bug ditemukan di Acara 23).
ALTER TABLE `mahasiswa`
  ADD UNIQUE KEY `nim` (`nim`);
