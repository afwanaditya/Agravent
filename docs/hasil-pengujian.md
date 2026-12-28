# Hasil Pengujian Otomatis Agravent

| | |
|---|---|
| Tanggal | 27 Desember 2026 |
| Acuan | Kriteria penerimaan US-01 s.d. US-22 (PRD 1.0) dan aturan bisnis KF-01 s.d. KF-22 (SRS 1.0) |
| Database uji | PostgreSQL 17 lokal, `agravent_test` di container `db-uji` |
| Hasil | **451 dari 451 kasus uji lulus, 0 gagal** |

Satu test dapat berisi beberapa kasus dengan data berbeda. Test yang menguji lebih dari satu kebutuhan muncul di setiap kode KF terkait, sehingga jumlah kasus pada tabel ringkasan lebih besar daripada totalnya.

## Ringkasan per kebutuhan

| Kode | Kebutuhan | Kasus uji | Gagal | Hasil |
|---|---|---:|---:|---|
| KF-01 | Autentikasi dan ubah password | 20 | 0 | Lulus |
| KF-02 | Pengelolaan akun | 33 | 0 | Lulus |
| KF-03 | Peran dan pembatasan akses | 112 | 0 | Lulus |
| KF-04 | Data master | 18 | 0 | Lulus |
| KF-05 | Draf event | 28 | 0 | Lulus |
| KF-06 | Kalender internal dan deteksi bentrok | 21 | 0 | Lulus |
| KF-07 | Kurasi dan status event | 17 | 0 | Lulus |
| KF-08 | Pengajuan izin dan unggah dokumen | 19 | 0 | Lulus |
| KF-09 | Verifikasi dokumen izin | 6 | 0 | Lulus |
| KF-10 | Perbaikan dan kirim ulang izin | 5 | 0 | Lulus |
| KF-11 | Keputusan izin | 16 | 0 | Lulus |
| KF-12 | Riwayat dan notifikasi izin | 5 | 0 | Lulus |
| KF-13 | Materi promosi | 16 | 0 | Lulus |
| KF-14 | Portal event publik | 16 | 0 | Lulus |
| KF-15 | Pencarian event publik | 15 | 0 | Lulus |
| KF-16 | Pencatatan evaluasi | 8 | 0 | Lulus |
| KF-17 | Validasi evaluasi | 24 | 0 | Lulus |
| KF-18 | Dashboard perbandingan dampak | 11 | 0 | Lulus |
| KF-19 | Ekspor PDF dan CSV | 8 | 0 | Lulus |
| KF-20 | Log audit | 21 | 0 | Lulus |
| KF-21 | Backup dan restore | 15 | 0 | Lulus |
| KF-22 | Panduan sesuai peran | 16 | 0 | Lulus |

## Bug yang ditemukan dan sudah diperbaiki

Pengujian pertama (435 kasus) menghasilkan 9 kasus gagal dari dua bug pada masukan yang tidak wajar. Keduanya sudah diperbaiki dan test-nya kini lulus.

| Bug | Kebutuhan | Penyebab | Perbaikan |
|---|---|---|---|
| ID pilihan yang terlalu besar menghasilkan galat 500 | KF-02, KF-04, KF-05 | Angka di luar rentang kolom `integer` dikirim ke PostgreSQL | Rentang ID diperiksa sebelum kueri dijalankan |
| Teks dengan UTF-8 rusak menghasilkan galat 500 | KF-02, KF-04 | Teks diteruskan ke PostgreSQL tanpa pemeriksaan encoding | Formulir menampilkan pesan validasi; pada URL karakternya diganti. Byte nol, yang sebelumnya memotong teks tanpa pemberitahuan, ditangani dengan cara yang sama |

## Penyesuaian dengan PRD dan SRS

| Kode | Penyesuaian |
|---|---|
| KF-20 | Log audit kini juga mencatat penambahan dan perubahan event, semua perubahan kategori, lokasi, dan penyelenggara, materi promosi, serta ubah password sendiri. Hanya kolom yang berubah yang dicatat, dan password maupun hash tidak pernah disimpan |
| KF-10 | Formulir perbaikan izin memiliki catatan opsional yang tampil di linimasa status |
| KF-04 | Nama kategori, serta kombinasi nama dan alamat lokasi, harus unik tanpa membedakan huruf besar dan kecil |

## Keputusan desain

### KF-04: status proses tidak dikelola lewat aplikasi

Status event, izin, dan evaluasi tetap ditentukan di dalam kode dan struktur database. Setiap status terikat pada aturan: `disetujui` membuka publikasi, `terpublikasi` membuat event terlihat di portal, dan `menunggu_keputusan` memberi wewenang kepada Kepala Dinas. Jika staf dapat mengganti atau menghapus status, aturan tersebut dapat berhenti bekerja. Status baru juga tidak berguna tanpa aturan yang menyertainya, sehingga perubahannya memang harus melalui pengembangan.

### KF-21: jadwal backup tetap dan restore hanya ke database uji

- **Jadwal backup** tetap pukul 01.00 WIB, dengan backup susulan bila terlewat. Jadwal yang dapat diubah dari aplikasi berisiko dimatikan atau dijarangkan tanpa sengaja, sehingga batas kehilangan data 24 jam (RPO) terlampaui.
- **Restore dari aplikasi** hanya ke database uji, karena restore menghapus isi database tujuan. Satu klik yang salah dapat menghapus seluruh data terbaru di database utama. Simulasi di database uji memenuhi syarat SRS untuk membuktikan arsip dapat dipulihkan. Pemulihan database utama dilakukan petugas teknis di server.

### KF-19: PDF tetap dibatasi 300 event

Waktu pembuatan PDF diukur di komputer pengembangan pada 27 Desember 2026, dengan database uji dan data yang terisi lengkap:

| Jumlah event | Waktu | Memori puncak |
|---:|---|---|
| 300 | 5,9 sampai 7,4 detik (5 kali) | 144 MB |
| 1.000 | 24,8 sampai 26,0 detik (5 kali) | 326 MB |
| 1.000, lima permintaan bersamaan | 41,1 sampai 42,0 detik | 326 MB per permintaan |

PDF 1.000 event melampaui batas 10 detik. Dengan batas memori server web 256 MB, prosesnya bahkan berhenti sebelum selesai. Karena itu batas 300 event dipertahankan. Di atas jumlah itu, halaman laporan meminta pengguna mempersempit filter atau memakai CSV, yang memuat semua event.

Artinya, target KNF-01 untuk PDF dengan 1.000 event dalam satu laporan **belum terpenuhi**. Waktu di server dinas dan pada 50 pengguna serentak masih perlu diukur dengan JMeter.

## Di luar cakupan

Uji beban JMeter (KNF-01), pemindaian OWASP ZAP (KNF-02), dan UAT (KNF-03) dilakukan terpisah. Tampilan di browser dan sambungan ke Supabase Storage yang asli juga tidak diuji di sini, karena test memakai penyimpanan tiruan.

## Rincian test

| Kode | Nama test | Hasil |
|---|---|---|
| KF-01 | `Acceptance\AccountTest::test_kf01_user_logs_in_and_out`<br>Pengguna dapat masuk dan keluar; password tersimpan sebagai hash | Lulus |
| KF-01 | `Acceptance\AccountTest::test_kf01_inactive_account_is_rejected_with_generic_message`<br>Akun nonaktif ditolak dan semua kegagalan login memberi pesan yang sama | Lulus |
| KF-01 | `Acceptance\AccountTest::test_kf01_changing_password_requires_the_old_one`<br>Ubah password wajib menyertakan password lama yang benar | Lulus |
| KF-01 | `Acceptance\AccountTest::test_kf01_session_expires_after_inactivity`<br>Sesi berakhir otomatis setelah periode tidak aktif | Lulus |
| KF-01 | `Acceptance\DataChangeAuditTest::test_kf20_own_password_change_is_logged_without_secrets`<br>Ubah password sendiri tercatat tanpa password maupun hash | Lulus |
| KF-01 | `Acceptance\HostileInputTest::test_kf01_malformed_login_is_rejected`<br>Login dengan karakter rusak ditolak tanpa galat server | Lulus |
| KF-01 | `AuthenticationTest::test_login_page_is_displayed` | Lulus |
| KF-01 | `AuthenticationTest::test_successful_login_records_last_login_time` | Lulus |
| KF-01 | `AuthenticationTest::test_all_login_failures_show_the_same_message` | Lulus |
| KF-01 | `AuthenticationTest::test_login_is_throttled_after_five_failures` | Lulus |
| KF-01 | `AuthenticationTest::test_user_can_log_out` | Lulus |
| KF-01 | `AuthenticationTest::test_session_ends_when_account_is_deactivated` | Lulus |
| KF-01 | `UpdatePasswordTest::test_guest_is_redirected_to_login` | Lulus |
| KF-01 | `UpdatePasswordTest::test_user_can_change_password_and_stays_logged_in` | Lulus |
| KF-01 | `UpdatePasswordTest::test_session_ends_when_password_is_changed_elsewhere` | Lulus |
| KF-01 | `UpdatePasswordTest::test_invalid_input_is_rejected` | Lulus (5 kasus) |
| KF-02 | `Acceptance\AccountTest::test_kf02_admin_creates_account_and_resets_password`<br>Admin membuat akun, email duplikat ditolak, dan reset password berlaku | Lulus |
| KF-02 | `Acceptance\AccountTest::test_kf02_deactivation_keeps_history_and_is_audited`<br>Menonaktifkan akun tidak menghapus event miliknya dan tercatat di log audit | Lulus |
| KF-02 | `Acceptance\HostileInputTest::test_malformed_query_does_not_crash`<br>Parameter URL yang rusak tidak menyebabkan galat server | Lulus (4 kasus) |
| KF-02 | `Acceptance\HostileInputTest::test_malformed_input_is_a_validation_error`<br>Isian formulir yang rusak ditolak sebagai data tidak valid, bukan galat server | Lulus (2 kasus) |
| KF-02 | `UserManagementTest::test_non_admin_gets_403_on_every_route` | Lulus (4 kasus) |
| KF-02 | `UserManagementTest::test_guest_is_redirected_to_login` | Lulus |
| KF-02 | `UserManagementTest::test_list_can_be_searched_and_filtered` | Lulus |
| KF-02 | `UserManagementTest::test_list_pagination_keeps_filters` | Lulus |
| KF-02 | `UserManagementTest::test_admin_can_create_account` | Lulus |
| KF-02 | `UserManagementTest::test_invalid_input_shows_indonesian_message` | Lulus (10 kasus) |
| KF-02 | `UserManagementTest::test_admin_can_edit_account_and_role` | Lulus |
| KF-02 | `UserManagementTest::test_edit_rejects_email_of_another_account` | Lulus |
| KF-02 | `UserManagementTest::test_admin_can_deactivate_and_reactivate_account` | Lulus |
| KF-02 | `UserManagementTest::test_admin_cannot_lock_out_own_account` | Lulus |
| KF-02 | `UserManagementTest::test_admin_can_reset_password_without_logging_it` | Lulus |
| KF-02 | `UserManagementTest::test_deactivated_account_is_rejected_on_next_request` | Lulus |
| KF-02 | `UserManagementTest::test_accounts_cannot_be_deleted` | Lulus |
| KF-03 | `Acceptance\AccessMatrixTest::test_every_protected_route_is_in_the_matrix`<br>Setiap route yang butuh login tercantum di matriks | Lulus |
| KF-03 | `Acceptance\AccessMatrixTest::test_route_is_only_open_to_permitted_roles`<br>Peran yang tidak berhak mendapat 403, tamu diarahkan ke login | Lulus (89 kasus) |
| KF-03 | `Acceptance\AccessMatrixTest::test_organizer_cannot_reach_data_of_another_organizer`<br>Penyelenggara mendapat 403 untuk data milik penyelenggara lain | Lulus (12 kasus) |
| KF-03 | `Acceptance\AccessMatrixTest::test_lists_do_not_leak_data_of_another_organizer`<br>Daftar dan formulir penyelenggara tidak memuat data penyelenggara lain | Lulus |
| KF-03 | `Acceptance\AccountTest::test_kf03_menu_only_links_to_permitted_pages`<br>Menu setiap peran berbeda dan tidak ada tautan menu yang berujung 403 | Lulus |
| KF-03 | `Acceptance\AccountTest::test_kf03_role_change_takes_effect_on_the_server`<br>Perubahan peran oleh admin langsung mengubah hak akses di server | Lulus |
| KF-03 | `RoleAccessTest::test_user_lands_on_own_dashboard_and_is_denied_others` | Lulus (5 kasus) |
| KF-03 | `RoleAccessTest::test_role_middleware_accepts_multiple_roles` | Lulus |
| KF-03 | `RoleAccessTest::test_guest_is_redirected_to_login` | Lulus |
| KF-04 | `Acceptance\EventTest::test_kf04_staff_manages_master_data_without_duplicates`<br>Staf mengelola kategori, nama kategori ganda ditolak | Lulus |
| KF-04 | `Acceptance\EventTest::test_kf04_category_name_is_unique_ignoring_case`<br>Nama kategori unik tanpa membedakan huruf besar dan kecil | Lulus |
| KF-04 | `Acceptance\EventTest::test_kf04_location_name_and_address_are_unique_together`<br>Kombinasi nama dan alamat lokasi unik; nama sama di alamat lain diterima | Lulus |
| KF-04 | `Acceptance\EventTest::test_kf04_used_master_data_can_only_be_deactivated`<br>Data master yang dipakai event tidak bisa dihapus, hanya dinonaktifkan | Lulus |
| KF-04 | `Acceptance\HostileInputTest::test_malformed_input_is_a_validation_error`<br>Isian formulir yang rusak ditolak sebagai data tidak valid, bukan galat server | Lulus (3 kasus) |
| KF-04 | `MasterDataTest::test_staff_can_create_update_and_delete_unused_data` | Lulus (3 kasus) |
| KF-04 | `MasterDataTest::test_used_data_can_only_be_deactivated` | Lulus (3 kasus) |
| KF-04 | `MasterDataTest::test_other_roles_get_403` | Lulus (3 kasus) |
| KF-04 | `MasterDataTest::test_validation_messages_are_in_indonesian` | Lulus |
| KF-04 | `MasterDataTest::test_organizer_owner_must_be_an_unassigned_organizer_account` | Lulus |
| KF-05 | `Acceptance\EventTest::test_kf05_organizer_saves_and_updates_draft`<br>Penyelenggara menyimpan event sebagai draft dan dapat memperbaruinya | Lulus |
| KF-05 | `Acceptance\EventTest::test_kf05_end_date_before_start_date_is_rejected`<br>Tanggal selesai sebelum tanggal mulai ditolak; tanggal yang sama diterima | Lulus |
| KF-05 | `Acceptance\EventTest::test_kf05_required_fields_are_validated`<br>Semua kolom wajib divalidasi sebelum event disimpan | Lulus |
| KF-05 | `Acceptance\HostileInputTest::test_malformed_query_does_not_crash`<br>Parameter URL yang rusak tidak menyebabkan galat server | Lulus |
| KF-05 | `Acceptance\HostileInputTest::test_malformed_input_is_a_validation_error`<br>Isian formulir yang rusak ditolak sebagai data tidak valid, bukan galat server | Lulus (3 kasus) |
| KF-05 | `Acceptance\HostileInputTest::test_kf05_null_byte_in_text_is_rejected`<br>Teks berisi byte nol ditolak, bukan dipotong diam-diam | Lulus |
| KF-05 | `EventDraftTest::test_organizer_creates_draft_under_own_organizer` | Lulus |
| KF-05 | `EventDraftTest::test_staff_must_choose_an_active_organizer` | Lulus |
| KF-05 | `EventDraftTest::test_all_fields_are_required` | Lulus |
| KF-05 | `EventDraftTest::test_schedule_must_not_end_before_it_starts` | Lulus |
| KF-05 | `EventDraftTest::test_inactive_master_data_is_hidden_and_rejected` | Lulus |
| KF-05 | `EventDraftTest::test_organizer_cannot_access_events_of_another_organizer` | Lulus |
| KF-05 | `EventDraftTest::test_organizer_can_only_edit_draft_or_revision` | Lulus (5 kasus) |
| KF-05 | `EventDraftTest::test_staff_sees_all_events_and_editing_keeps_the_organizer` | Lulus |
| KF-05 | `EventDraftTest::test_account_without_active_organizer_cannot_create_event` | Lulus |
| KF-05 | `EventDraftTest::test_other_roles_get_403` | Lulus |
| KF-05 | `PermitTest::test_permit_status_locks_event_editing_for_organizer_only` | Lulus (6 kasus) |
| KF-06 | `Acceptance\EventTest::test_kf06_overlapping_events_at_the_same_location_are_marked`<br>Deteksi bentrok di kalender internal | Lulus (5 kasus) |
| KF-06 | `Acceptance\EventTest::test_kf06_different_locations_do_not_conflict`<br>Event di lokasi berbeda tidak dianggap bentrok | Lulus |
| KF-06 | `Acceptance\HostileInputTest::test_malformed_query_does_not_crash`<br>Parameter URL yang rusak tidak menyebabkan galat server | Lulus |
| KF-06 | `CalendarTest::test_seeded_conflict_is_marked_on_calendar_and_detail` | Lulus |
| KF-06 | `CalendarTest::test_conflict_requires_overlapping_dates_and_daily_hours` | Lulus (9 kasus) |
| KF-06 | `CalendarTest::test_events_at_different_locations_do_not_conflict` | Lulus |
| KF-06 | `CalendarTest::test_conflict_is_marked_even_when_the_other_event_is_filtered_out` | Lulus |
| KF-06 | `CalendarTest::test_month_navigation_and_filters_work_in_both_views` | Lulus |
| KF-06 | `CalendarTest::test_other_roles_get_403` | Lulus |
| KF-07 | `Acceptance\EventTest::test_kf07_revision_and_cancellation_require_a_reason`<br>Permintaan revisi dan pembatalan ditolak tanpa alasan tertulis | Lulus |
| KF-07 | `Acceptance\EventTest::test_kf07_publication_requires_an_approved_permit`<br>Event hanya bisa dipublikasikan setelah izinnya disetujui | Lulus |
| KF-07 | `Acceptance\EventTest::test_kf07_status_is_synchronised_to_the_portal`<br>Perubahan status langsung terlihat di portal publik | Lulus |
| KF-07 | `EventStatusTest::test_staff_can_change_status_and_it_is_audited` | Lulus (4 kasus) |
| KF-07 | `EventStatusTest::test_invalid_status_change_is_rejected` | Lulus (4 kasus) |
| KF-07 | `EventStatusTest::test_publishing_requires_an_approved_permit` | Lulus |
| KF-07 | `EventStatusTest::test_only_staff_can_change_status` | Lulus |
| KF-07 | `EventStatusTest::test_department_head_has_read_only_access` | Lulus |
| KF-07 | `EventStatusTest::test_organizer_sees_revision_note_and_resubmits` | Lulus |
| KF-07 | `EventStatusTest::test_organizer_cannot_resubmit_event_of_another_organizer` | Lulus |
| KF-07 | `EventStatusTest::test_changing_published_schedule_requires_a_reason` | Lulus |
| KF-08 | `Acceptance\HostileInputTest::test_kf08_malformed_file_name_does_not_crash`<br>Nama berkas dengan UTF-8 rusak tidak menyebabkan galat server | Lulus |
| KF-08 | `Acceptance\PermitTest::test_kf08_submission_gets_a_unique_number`<br>Setiap pengajuan mendapat nomor unik, berstatus diajukan, dan berkasnya di disk privat | Lulus |
| KF-08 | `Acceptance\PermitTest::test_kf08_unsafe_file_is_rejected`<br>Berkas dengan tipe atau ukuran terlarang ditolak | Lulus (5 kasus) |
| KF-08 | `Acceptance\PermitTest::test_kf08_permitted_files_are_accepted`<br>PDF, JPG, dan PNG diterima, termasuk tepat 5 MB | Lulus |
| KF-08 | `PermitTest::test_submission_stores_private_files_number_and_history` | Lulus |
| KF-08 | `PermitTest::test_numbers_are_sequential_per_year` | Lulus |
| KF-08 | `PermitTest::test_invalid_file_is_rejected` | Lulus (4 kasus) |
| KF-08 | `PermitTest::test_images_are_accepted_and_required_documents_are_enforced` | Lulus |
| KF-08 | `PermitTest::test_only_own_eligible_events_can_be_submitted` | Lulus |
| KF-08 | `PermitTest::test_only_authorized_users_can_view_and_download_documents` | Lulus |
| KF-08 | `PermitTest::test_guest_cannot_download_documents` | Lulus |
| KF-08 | `PermitTest::test_permit_form_contains_summary_of_each_eligible_event` | Lulus |
| KF-09 | `Acceptance\PermitTest::test_kf09_one_rejected_document_returns_the_application`<br>Satu dokumen perlu revisi mengembalikan pengajuan beserta catatannya | Lulus |
| KF-09 | `Acceptance\PermitTest::test_kf09_valid_documents_are_forwarded`<br>Pengajuan dengan semua dokumen valid diteruskan ke Kepala Dinas | Lulus |
| KF-09 | `PermitTest::test_full_revision_flow` | Lulus |
| KF-09 | `PermitTest::test_verification_requires_result_and_notes` | Lulus |
| KF-09 | `PermitTest::test_actions_are_forbidden_outside_role_owner_or_status` | Lulus |
| KF-09 | `PermitTest::test_staff_and_department_head_see_event_summary_and_conflicts` | Lulus |
| KF-10 | `Acceptance\PermitTest::test_kf10_resubmission_adds_a_version_and_keeps_the_old_file`<br>Unggah ulang menaikkan versi, berkas lama tetap tersimpan, dan kembali ke antrean | Lulus |
| KF-10 | `Acceptance\PermitTest::test_kf10_optional_note_is_shown_in_the_timeline`<br>Catatan perbaikan opsional tersimpan di riwayat dan tampil di linimasa | Lulus |
| KF-10 | `Acceptance\PermitTest::test_kf10_note_may_be_empty`<br>Perbaikan tanpa catatan tetap diterima | Lulus |
| KF-10 | `PermitTest::test_full_revision_flow` | Lulus |
| KF-10 | `PermitTest::test_actions_are_forbidden_outside_role_owner_or_status` | Lulus |
| KF-11 | `Acceptance\PermitTest::test_kf11_only_awaiting_permits_can_be_decided`<br>Izin hanya dapat diputus saat menunggu keputusan | Lulus (5 kasus) |
| KF-11 | `Acceptance\PermitTest::test_kf11_rejection_requires_a_reason_and_is_audited`<br>Penolakan wajib beralasan; tanggal keputusan dari server dan tercatat di log audit | Lulus |
| KF-11 | `PermitDecisionTest::test_department_head_decides_permit` | Lulus (3 kasus) |
| KF-11 | `PermitDecisionTest::test_rejection_requires_a_reason_and_decision_must_be_valid` | Lulus |
| KF-11 | `PermitDecisionTest::test_only_permits_awaiting_decision_can_be_decided` | Lulus (5 kasus) |
| KF-11 | `PermitDecisionTest::test_other_roles_cannot_decide` | Lulus |
| KF-12 | `Acceptance\PermitTest::test_kf12_every_transition_creates_history_and_notifications`<br>Setiap perpindahan status membentuk satu riwayat dan notifikasi ke pihak terkait | Lulus |
| KF-12 | `NotificationTest::test_each_transition_notifies_the_right_recipients` | Lulus |
| KF-12 | `NotificationTest::test_user_sees_and_opens_only_own_notifications` | Lulus |
| KF-12 | `NotificationTest::test_user_can_mark_all_as_read` | Lulus |
| KF-12 | `NotificationTest::test_roles_without_notifications_get_403_and_no_bell` | Lulus |
| KF-13 | `Acceptance\PublicPortalTest::test_kf13_promotion_is_optimised_and_can_be_switched_off`<br>Promosi 1:1 dengan event, poster dioptimasi, dan bisa dinonaktifkan | Lulus |
| KF-13 | `Acceptance\PublicPortalTest::test_kf13_invalid_poster_is_rejected`<br>Poster yang bukan gambar atau lebih dari 5 MB ditolak | Lulus |
| KF-13 | `EventPromotionTest::test_staff_creates_and_publishes_promotion_with_resized_poster` | Lulus |
| KF-13 | `EventPromotionTest::test_first_publication_date_is_kept_and_editor_is_updated` | Lulus |
| KF-13 | `EventPromotionTest::test_new_poster_replaces_old_file_and_missing_poster_keeps_it` | Lulus |
| KF-13 | `EventPromotionTest::test_sideways_jpeg_is_stored_upright` | Lulus |
| KF-13 | `EventPromotionTest::test_invalid_poster_is_rejected` | Lulus (6 kasus) |
| KF-13 | `EventPromotionTest::test_required_fields` | Lulus |
| KF-13 | `EventPromotionTest::test_promotion_can_only_go_live_for_published_event` | Lulus |
| KF-13 | `EventPromotionTest::test_live_promotion_stays_editable_after_cancellation` | Lulus |
| KF-13 | `EventPromotionTest::test_other_roles_and_guests_are_rejected` | Lulus |
| KF-14 | `Acceptance\EventTest::test_kf07_status_is_synchronised_to_the_portal`<br>Perubahan status langsung terlihat di portal publik | Lulus |
| KF-14 | `Acceptance\PublicPortalTest::test_kf14_guest_only_sees_public_events`<br>Portal tanpa login hanya menampilkan event terpublikasi dan dibatalkan | Lulus (5 kasus) |
| KF-14 | `Acceptance\PublicPortalTest::test_kf14_changed_schedule_is_labelled`<br>Perubahan jadwal wajib beralasan dan tampil sebagai label di portal | Lulus |
| KF-14 | `PortalTest::test_guest_sees_only_published_and_cancelled_events` | Lulus |
| KF-14 | `PortalTest::test_hidden_event_is_also_404_for_logged_in_staff` | Lulus |
| KF-14 | `PortalTest::test_calendar_bars_span_weeks_and_neighbouring_months` | Lulus |
| KF-14 | `PortalTest::test_invalid_month_falls_back_to_current_month` | Lulus (3 kasus) |
| KF-14 | `PortalTest::test_detail_uses_live_promotion_and_falls_back_to_event_data` | Lulus |
| KF-14 | `PortalTest::test_changed_and_cancelled_events_show_label_and_reason` | Lulus |
| KF-14 | `PortalTest::test_cancellation_reason_is_cleared_when_event_is_published_again` | Lulus |
| KF-15 | `Acceptance\HostileInputTest::test_malformed_query_does_not_crash`<br>Parameter URL yang rusak tidak menyebabkan galat server | Lulus |
| KF-15 | `Acceptance\PublicPortalTest::test_kf15_filters_combine_with_pagination`<br>Kata kunci, tanggal, kategori, dan lokasi dapat digabung dengan pagination | Lulus |
| KF-15 | `EventSearchTest::test_keywords_match_name_and_description_case_insensitively` | Lulus |
| KF-15 | `EventSearchTest::test_filters_can_be_combined` | Lulus |
| KF-15 | `EventSearchTest::test_date_range_overlaps_and_may_be_open_or_reversed` | Lulus |
| KF-15 | `EventSearchTest::test_hidden_events_are_never_found` | Lulus |
| KF-15 | `EventSearchTest::test_pagination_keeps_filters` | Lulus |
| KF-15 | `EventSearchTest::test_empty_result_shows_message_and_reset` | Lulus |
| KF-15 | `EventSearchTest::test_options_come_from_active_master_data` | Lulus |
| KF-15 | `EventSearchTest::test_malformed_input_is_ignored` | Lulus (4 kasus) |
| KF-15 | `EventSearchTest::test_query_count_does_not_grow_with_results` | Lulus |
| KF-15 | `EventSearchTest::test_gsap_script_is_loaded_only_on_portal` | Lulus |
| KF-16 | `Acceptance\ImpactTest::test_kf16_indicators_are_stored_with_units`<br>Empat indikator tersimpan dengan satuan baku dan menunggu validasi | Lulus |
| KF-16 | `Acceptance\ImpactTest::test_kf16_source_and_period_are_required`<br>Sumber dan periode wajib diisi, jumlah responden opsional | Lulus |
| KF-16 | `Acceptance\ImpactTest::test_kf16_only_own_completed_events`<br>Penyelenggara hanya mengisi evaluasi event miliknya yang sudah terlaksana | Lulus |
| KF-16 | `EventEvaluationTest::test_full_flow_from_submission_to_validation` | Lulus |
| KF-16 | `EventEvaluationTest::test_total_is_calculated_only_when_both_visitor_counts_are_filled` | Lulus |
| KF-16 | `EventEvaluationTest::test_decimal_values_are_stored_and_formatted` | Lulus |
| KF-16 | `EventEvaluationTest::test_organizer_can_only_fill_own_completed_published_event` | Lulus |
| KF-16 | `EventEvaluationTest::test_staff_can_fill_any_completed_event` | Lulus |
| KF-17 | `Acceptance\ImpactTest::test_kf17_out_of_range_values_are_rejected`<br>Nilai di luar rentang logis ditolak | Lulus (5 kasus) |
| KF-17 | `Acceptance\ImpactTest::test_kf17_empty_is_null_and_zero_stays_zero`<br>Nilai kosong disimpan NULL ("Belum Tersedia"), nilai nol tetap 0 | Lulus |
| KF-17 | `Acceptance\ImpactTest::test_kf17_data_can_be_returned_and_then_validated`<br>Data bermasalah dikembalikan dengan catatan, lalu dapat divalidasi setelah diperbaiki | Lulus |
| KF-17 | `EventEvaluationTest::test_full_flow_from_submission_to_validation` | Lulus |
| KF-17 | `EventEvaluationTest::test_invalid_values_are_rejected` | Lulus (13 kasus) |
| KF-17 | `EventEvaluationTest::test_staff_can_validate_own_evaluation_and_both_ids_are_audited` | Lulus |
| KF-17 | `EventEvaluationTest::test_validating_keeps_original_submitter` | Lulus |
| KF-17 | `EventEvaluationTest::test_only_staff_can_validate` | Lulus |
| KF-18 | `Acceptance\HostileInputTest::test_malformed_query_does_not_crash`<br>Parameter URL yang rusak tidak menyebabkan galat server | Lulus |
| KF-18 | `Acceptance\ImpactTest::test_kf18_null_is_not_counted_as_zero`<br>NULL tidak ikut dihitung dalam rata-rata, sedangkan 0 ikut dihitung | Lulus |
| KF-18 | `Acceptance\ImpactTest::test_kf18_only_validated_data_is_used`<br>Hanya data tervalidasi yang masuk dashboard, lengkap dengan satuan | Lulus |
| KF-18 | `ImpactReportTest::test_only_head_and_staff_can_open_report` | Lulus (3 kasus) |
| KF-18 | `ImpactReportTest::test_null_values_are_excluded_from_averages_but_zero_is_counted` | Lulus |
| KF-18 | `ImpactReportTest::test_indicator_without_any_data_is_shown_as_unavailable` | Lulus |
| KF-18 | `ImpactReportTest::test_only_latest_validated_evaluation_per_event_is_used` | Lulus |
| KF-18 | `ImpactReportTest::test_filters_apply_to_dashboard_and_csv` | Lulus |
| KF-18 | `ImpactReportTest::test_seeders_can_run_repeatedly` | Lulus |
| KF-19 | `Acceptance\ImpactTest::test_kf19_exports_follow_the_active_filter`<br>PDF dan CSV mengikuti filter aktif; PDF memuat kop, periode, ringkasan; CSV UTF-8 | Lulus |
| KF-19 | `ImpactReportTest::test_only_head_and_staff_can_open_report` | Lulus (3 kasus) |
| KF-19 | `ImpactReportTest::test_filters_apply_to_dashboard_and_csv` | Lulus |
| KF-19 | `ImpactReportTest::test_csv_is_readable_by_excel_and_leaves_missing_values_empty` | Lulus |
| KF-19 | `ImpactReportTest::test_pdf_is_a4_and_follows_filters` | Lulus |
| KF-19 | `ImpactReportTest::test_pdf_over_limit_asks_user_to_narrow_filter` | Lulus |
| KF-20 | `Acceptance\AccountTest::test_kf02_deactivation_keeps_history_and_is_audited`<br>Menonaktifkan akun tidak menghapus event miliknya dan tercatat di log audit | Lulus |
| KF-20 | `Acceptance\DataChangeAuditTest::test_kf20_schedule_change_is_logged`<br>Perubahan jadwal event mencatat hanya kolom yang berubah, sebelum dan sesudah | Lulus |
| KF-20 | `Acceptance\DataChangeAuditTest::test_kf20_new_event_and_location_change_are_logged`<br>Event baru dan perubahan lokasinya tercatat, dengan nama lokasi di detail log | Lulus |
| KF-20 | `Acceptance\DataChangeAuditTest::test_kf20_saving_without_changes_is_not_logged`<br>Menyimpan tanpa perubahan tidak membuat log | Lulus |
| KF-20 | `Acceptance\DataChangeAuditTest::test_kf20_master_data_changes_are_logged`<br>Tambah, edit, nonaktifkan, aktifkan, dan hapus data master tercatat | Lulus (3 kasus) |
| KF-20 | `Acceptance\DataChangeAuditTest::test_kf20_refused_deletion_is_not_logged`<br>Penghapusan data master yang ditolak tidak membuat log | Lulus |
| KF-20 | `Acceptance\DataChangeAuditTest::test_kf20_promotion_changes_are_logged`<br>Pembuatan promosi serta perubahan poster dan status publikasi tercatat | Lulus |
| KF-20 | `Acceptance\DataChangeAuditTest::test_kf20_own_password_change_is_logged_without_secrets`<br>Ubah password sendiri tercatat tanpa password maupun hash | Lulus |
| KF-20 | `Acceptance\HostileInputTest::test_malformed_query_does_not_crash`<br>Parameter URL yang rusak tidak menyebabkan galat server | Lulus |
| KF-20 | `Acceptance\OperationsTest::test_kf20_log_shows_actor_time_action_and_changes`<br>Log memuat pelaku, waktu server, aksi, tabel, dan ringkasan perubahan | Lulus |
| KF-20 | `Acceptance\OperationsTest::test_kf20_log_is_append_only`<br>Log audit append-only: tidak ada route ubah/hapus dan model menolaknya | Lulus |
| KF-20 | `Acceptance\PermitTest::test_kf11_rejection_requires_a_reason_and_is_audited`<br>Penolakan wajib beralasan; tanggal keputusan dari server dan tercatat di log audit | Lulus |
| KF-20 | `AuditLogTest::test_only_admin_can_read_logs` | Lulus |
| KF-20 | `AuditLogTest::test_all_required_actions_are_logged_without_password` | Lulus |
| KF-20 | `AuditLogTest::test_password_fields_are_removed_for_any_table` | Lulus |
| KF-20 | `AuditLogTest::test_logs_can_be_filtered` | Lulus |
| KF-20 | `AuditLogTest::test_pagination_keeps_filters` | Lulus |
| KF-20 | `AuditLogTest::test_detail_highlights_changed_fields` | Lulus |
| KF-20 | `AuditLogTest::test_logs_are_append_only` | Lulus |
| KF-21 | `Acceptance\BackupRestoreTest::test_kf21_manual_backup_can_be_restored`<br>Backup manual berisi database dan berkas, lalu dapat dipulihkan ke database uji | Lulus |
| KF-21 | `Acceptance\OperationsTest::test_kf21_backup_is_scheduled_daily`<br>Backup otomatis terjadwal setiap hari (RPO maksimal 24 jam) | Lulus |
| KF-21 | `BackupTest::test_only_admin_can_access_backups` | Lulus |
| KF-21 | `BackupTest::test_admin_sees_archives_newest_first_and_can_download` | Lulus |
| KF-21 | `BackupTest::test_only_local_test_database_is_an_allowed_target` | Lulus (5 kasus) |
| KF-21 | `BackupTest::test_refused_restore_is_logged_and_runs_nothing` | Lulus |
| KF-21 | `BackupTest::test_damaged_archive_is_rejected_before_database_is_touched` | Lulus |
| KF-21 | `BackupTest::test_failed_backup_is_logged_without_password` | Lulus |
| KF-21 | `BackupTest::test_scheduled_backup_uses_first_admin_and_skips_recent_archive` | Lulus |
| KF-21 | `BackupTest::test_only_one_operation_runs_at_a_time` | Lulus |
| KF-21 | `BackupTest::test_only_seven_newest_archives_are_kept` | Lulus |
| KF-22 | `Acceptance\OperationsTest::test_kf22_each_role_sees_its_own_guides`<br>Setiap peran melihat panduannya sendiri dan panduan publik, bukan milik peran lain | Lulus |
| KF-22 | `Acceptance\OperationsTest::test_kf22_guest_reads_only_public_guides`<br>Tamu membaca panduan publik tanpa login, panduan peran ditolak | Lulus |
| KF-22 | `UserGuideTest::test_admin_manages_guides_and_every_change_is_logged` | Lulus |
| KF-22 | `UserGuideTest::test_only_admin_can_manage_guides` | Lulus |
| KF-22 | `UserGuideTest::test_invalid_input_is_rejected` | Lulus (7 kasus) |
| KF-22 | `UserGuideTest::test_only_admin_can_open_guides_of_other_roles` | Lulus |
| KF-22 | `UserGuideTest::test_public_option_replaces_masyarakat_role` | Lulus |
| KF-22 | `UserGuideTest::test_admin_can_open_role_guide_from_management_page` | Lulus |
| KF-22 | `UserGuideTest::test_guest_can_read_only_public_guides` | Lulus |
| KF-22 | `UserGuideTest::test_deactivated_account_cannot_read_role_guide` | Lulus |
| Alur utama | `Acceptance\MainFlowTest::test_event_goes_from_draft_to_impact_report`<br>Dari draf event sampai laporan dampak: izin, revisi, keputusan, promosi, portal, evaluasi | Lulus |
| Pendukung | `Unit\DatabaseGuardTest::test_local_test_database_is_accepted` | Lulus |
| Pendukung | `Unit\DatabaseGuardTest::test_any_other_database_stops_the_tests` | Lulus (6 kasus) |
| Pendukung | `Unit\ExampleTest::test_that_true_is_true` | Lulus |
| Pendukung | `MoveUploadsToSupabaseTest::test_files_keep_their_path_and_local_copies_remain` | Lulus |
| Pendukung | `MoveUploadsToSupabaseTest::test_different_file_in_bucket_is_not_overwritten` | Lulus |
| Pendukung | `MoveUploadsToSupabaseTest::test_file_recorded_in_database_but_missing_is_reported` | Lulus |

## Menjalankan ulang

```bash
docker compose up -d db-uji
docker compose exec app php artisan test
docker compose exec app php artisan test --group=KF-08
```

Database uji dibuat otomatis. Test berhenti sebelum menyentuh database apabila koneksinya mengarah ke Supabase atau ke database selain `agravent_test`.
