<?php

namespace Database\Seeders;

use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\BusinessUnit;
use App\Models\LeadSource;
use App\Models\Pipeline;
use App\Models\PipelineStage;
use App\Models\Document;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Quote;
use App\Models\Shortcut;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'category.view',
            'category.create',
            'category.update',
            'category.delete',
            'project.view',
            'project.create',
            'project.update',
            'project.delete',
            'task.view',
            'task.create',
            'task.update',
            'task.delete',
            'attachment.upload',
            'attachment.delete',
            'attachment.reorder',
            'comment.create',
            'comment.update-own',
            'comment.delete-own',
            'comment.manage-all',
            'board.create',
            'board.update',
            'board.delete',
            'shortcut.manage',
            'shortcut.manage-global',
            'business-unit.manage',
            'crm.manage',
            'company.manage',
            'contact.manage',
            'lead.manage',
            'prospect.manage',
            'pipeline.manage',
            'opportunity.manage',
            'follow-up.manage',
            'activity.view',
            'activity.manage',
            'campaign.manage',
            'content.manage',
            'kpi.manage',
            'report.view',
            'cross-sell.manage',
            'quote.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission);
        }

        $superAdminRole = Role::findOrCreate('super-admin');
        $superAdminRole->syncPermissions($permissions);

        $user = User::firstOrCreate(
            ['email' => 'admin@mwork.local'],
            [
                'name'     => 'Admin MWork',
                'password' => Hash::make('password'),
            ]
        );

        $workspace = Workspace::firstOrCreate(
            ['owner_id' => $user->id, 'name' => 'My Workspace'],
            ['slug' => 'my-workspace']
        );

        WorkspaceMember::firstOrCreate(
            ['workspace_id' => $workspace->id, 'user_id' => $user->id],
            ['role' => 'owner', 'joined_at' => now()]
        );

        if (!$user->hasRole('super-admin')) {
            $user->assignRole($superAdminRole);
        }

        $user->update(['current_workspace_id' => $workspace->id]);

        $gunungMedia = BusinessUnit::firstOrCreate(
            ['workspace_id' => $workspace->id, 'slug' => 'gunung-media'],
            [
                'name' => 'Gunung Media',
                'code' => 'GM',
                'description' => 'Unit bisnis untuk sistem informasi, website, digital workflow, dan layanan transformasi digital.',
                'color' => '#0f766e',
                'is_active' => true,
                'sort_order' => 0,
            ]
        );

        $gmComp = BusinessUnit::firstOrCreate(
            ['workspace_id' => $workspace->id, 'slug' => 'gmcomp'],
            [
                'name' => 'GMComp',
                'code' => 'GMC',
                'description' => 'Unit bisnis untuk penjualan komputer, servis, instalasi, dan after-sales.',
                'color' => '#2563eb',
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        $leadSources = [
            'Website',
            'WhatsApp',
            'Instagram',
            'Facebook',
            'TikTok',
            'Referral',
            'Marketplace',
            'Event',
            'Pelatihan',
            'Pelanggan lama',
            'Outbound prospecting',
            'Kunjungan langsung',
            'Lainnya',
        ];

        foreach ($leadSources as $index => $source) {
            LeadSource::firstOrCreate(
                ['workspace_id' => $workspace->id, 'name' => $source],
                [
                    'channel' => $source,
                    'is_active' => true,
                    'sort_order' => $index,
                ]
            );
        }

        $gunungPipeline = Pipeline::firstOrCreate(
            ['workspace_id' => $workspace->id, 'business_unit_id' => $gunungMedia->id, 'name' => 'Gunung Media Sales Pipeline'],
            [
                'description' => 'Pipeline awal untuk Gunung Media.',
                'is_default' => true,
                'is_active' => true,
                'sort_order' => 0,
            ]
        );

        $gmCompPipeline = Pipeline::firstOrCreate(
            ['workspace_id' => $workspace->id, 'business_unit_id' => $gmComp->id, 'name' => 'GMComp Sales Pipeline'],
            [
                'description' => 'Pipeline awal untuk GMComp.',
                'is_default' => true,
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        foreach ([
            $gunungPipeline->id => [
                ['name' => 'Lead baru', 'slug' => 'lead-baru', 'color' => '#60a5fa', 'probability' => 10, 'sort_order' => 0],
                ['name' => 'Terverifikasi', 'slug' => 'terverifikasi', 'color' => '#34d399', 'probability' => 20, 'sort_order' => 1],
                ['name' => 'Discovery', 'slug' => 'discovery', 'color' => '#f59e0b', 'probability' => 30, 'sort_order' => 2],
                ['name' => 'Qualified', 'slug' => 'qualified', 'color' => '#8b5cf6', 'probability' => 40, 'sort_order' => 3],
                ['name' => 'Proposal dikirim', 'slug' => 'proposal-dikirim', 'color' => '#ec4899', 'probability' => 60, 'sort_order' => 4],
                ['name' => 'Won', 'slug' => 'won', 'color' => '#10b981', 'probability' => 100, 'sort_order' => 5, 'is_won' => true],
                ['name' => 'Lost', 'slug' => 'lost', 'color' => '#ef4444', 'probability' => 0, 'sort_order' => 6, 'is_lost' => true],
            ],
            $gmCompPipeline->id => [
                ['name' => 'Pertanyaan baru', 'slug' => 'pertanyaan-baru', 'color' => '#60a5fa', 'probability' => 10, 'sort_order' => 0],
                ['name' => 'Kebutuhan diketahui', 'slug' => 'kebutuhan-diketahui', 'color' => '#34d399', 'probability' => 25, 'sort_order' => 1],
                ['name' => 'Penawaran diberikan', 'slug' => 'penawaran-diberikan', 'color' => '#f59e0b', 'probability' => 45, 'sort_order' => 2],
                ['name' => 'Menunggu konfirmasi', 'slug' => 'menunggu-konfirmasi', 'color' => '#8b5cf6', 'probability' => 60, 'sort_order' => 3],
                ['name' => 'Transaksi berhasil', 'slug' => 'transaksi-berhasil', 'color' => '#10b981', 'probability' => 100, 'sort_order' => 4, 'is_won' => true],
                ['name' => 'Tidak jadi', 'slug' => 'tidak-jadi', 'color' => '#ef4444', 'probability' => 0, 'sort_order' => 5, 'is_lost' => true],
            ],
        ] as $pipelineId => $stages) {
            foreach ($stages as $stage) {
                PipelineStage::firstOrCreate(
                    ['pipeline_id' => $pipelineId, 'slug' => $stage['slug']],
                    $stage + ['is_active' => true]
                );
            }
        }

        $quotes = [
            ['content' => 'Kemajuan kecil yang dikerjakan konsisten lebih berharga daripada rencana besar yang tidak pernah dimulai.', 'author' => 'TeamGM'],
            ['content' => 'Task yang jelas mengurangi debat yang tidak perlu dan mempercepat eksekusi.', 'author' => 'TeamGM'],
            ['content' => 'Disiplin pada detail kecil biasanya menyelamatkan proyek dari masalah besar.', 'author' => 'TeamGM'],
            ['content' => 'Pekerjaan yang selesai lebih berguna daripada ide yang hanya terdengar menarik.', 'author' => 'TeamGM'],
            ['content' => 'Komunikasi yang singkat, jelas, dan tepat waktu adalah bagian dari produktivitas.', 'author' => 'TeamGM'],
            ['content' => 'Jika prioritas berubah, backlog harus ikut berubah. Jangan biarkan sistem berbohong.', 'author' => 'TeamGM'],
            ['content' => 'Board yang rapi membantu tim melihat hambatan sebelum hambatan itu menjadi krisis.', 'author' => 'TeamGM'],
            ['content' => 'Kecepatan tanpa kejelasan sering berakhir pada kerja ulang.', 'author' => 'TeamGM'],
            ['content' => 'Sistem yang baik membuat pekerjaan benar menjadi lebih mudah daripada pekerjaan asal jadi.', 'author' => 'TeamGM'],
            ['content' => 'Proyek bergerak maju ketika keputusan dicatat, bukan hanya dibicarakan.', 'author' => 'TeamGM'],
            ['content' => 'Tugas yang tidak punya owner biasanya hanya menunggu untuk terlupakan.', 'author' => 'TeamGM'],
            ['content' => 'Review yang jujur lebih murah daripada memperbaiki kesalahan yang sudah terlanjur besar.', 'author' => 'TeamGM'],
        ];

        foreach ($quotes as $index => $quote) {
            Quote::firstOrCreate(
                ['content' => $quote['content']],
                [
                    'author' => $quote['author'],
                    'is_active' => true,
                    'sort_order' => $index,
                    'created_by' => $user->id,
                ]
            );
        }

        $project = Project::firstOrCreate(
            ['workspace_id' => $workspace->id, 'name' => 'Demo Project'],
            [
                'status'      => 'active',
                'priority'    => 'medium',
                'cover_color' => '#6366f1',
            ]
        );

        ProjectMember::firstOrCreate(
            ['project_id' => $project->id, 'user_id' => $user->id],
            ['role' => 'manager', 'added_by' => $user->id]
        );

        if (!Board::where('project_id', $project->id)->exists()) {
            $board = Board::create([
                'project_id' => $project->id,
                'name'       => 'Main Board',
                'is_default' => true,
                'order'      => 0,
            ]);

            $columns = [
                ['name' => 'Backlog',     'color' => '#94a3b8', 'order' => 0, 'auto_complete' => false],
                ['name' => 'To Do',       'color' => '#60a5fa', 'order' => 1, 'auto_complete' => false],
                ['name' => 'In Progress', 'color' => '#f59e0b', 'order' => 2, 'auto_complete' => false],
                ['name' => 'Review',      'color' => '#a78bfa', 'order' => 3, 'auto_complete' => false],
                ['name' => 'Done',        'color' => '#34d399', 'order' => 4, 'auto_complete' => true],
            ];

            foreach ($columns as $col) {
                BoardColumn::create(array_merge($col, ['board_id' => $board->id]));
            }
        }

        $legacyLinks = [
            [
                'name' => 'Aplikasi Penjualan',
                'description' => 'Transaksi penjualan dan monitoring stok barang.',
                'url' => 'http://penjualan.gunungmedia.com',
                'icon' => '🛒',
                'color' => '#16a34a',
                'category' => 'Sales & Service',
                'document_type' => 'website',
            ],
            [
                'name' => 'List Kerja Crew',
                'description' => 'Daftar kerja harian untuk seluruh crew GM.',
                'url' => 'https://docs.google.com/spreadsheets/d/1oKNY65NhLp3xQ3iN0BAKvqbq8iaE9JpCGtgKWtXR01o/edit?gid=2108985379#gid=2108985379',
                'icon' => '📋',
                'color' => '#2563eb',
                'category' => 'HRD',
                'document_type' => 'google_sheets',
            ],
            [
                'name' => 'Laporan Keuangan',
                'description' => 'Rekap laporan keuangan dan transaksi bulanan.',
                'url' => 'https://docs.google.com/spreadsheets/d/1iF9VaAjhRxQL7yNMKPKZ1po5CWdvGh29fN1I2KwRBfk/edit',
                'icon' => '📊',
                'color' => '#059669',
                'category' => 'Finance',
                'document_type' => 'google_sheets',
            ],
            [
                'name' => 'List Stok',
                'description' => 'Daftar stok barang terkini dan update harga.',
                'url' => 'https://docs.google.com/spreadsheets/d/1HT8jN8nKvA_KHT13Um8gADeOOiWpUGEC/edit#gid=829321682',
                'icon' => '📦',
                'color' => '#0f766e',
                'category' => 'Sales & Service',
                'document_type' => 'google_sheets',
            ],
            [
                'name' => 'Update Harga',
                'description' => 'Update harga barang dan produk terbaru.',
                'url' => 'https://docs.google.com/spreadsheets/d/1rfy07k7PCn9ZqPITpYH-N-lt16GS08XB08ngqlR-4ws/edit?usp=drive_link',
                'icon' => '💵',
                'color' => '#65a30d',
                'category' => 'Sales & Service',
                'document_type' => 'google_sheets',
            ],
            [
                'name' => 'Agenda Surat',
                'description' => 'Pengelolaan surat masuk, keluar dan disposisi agenda.',
                'url' => 'https://docs.google.com/spreadsheets/d/1nWKDX2LlhaXulYunU9nbvZJ4JB-HZTz5/edit?gid=301390190#gid=301390190',
                'icon' => '📒',
                'color' => '#7c3aed',
                'category' => 'Administration',
                'document_type' => 'google_sheets',
            ],
            [
                'name' => 'Pajak GM',
                'description' => 'Dokumentasi dan pelaporan pajak Gunung Media.',
                'url' => 'https://drive.google.com/drive/folders/10P74K_Lka6wyKPjBY-vvt5piCNYPgxId?hl=ID',
                'icon' => '🧾',
                'color' => '#dc2626',
                'category' => 'Finance',
                'document_type' => 'google_drive',
            ],
            [
                'name' => 'Proposal Penawaran',
                'description' => 'Proposal penawaran dan dokumen kerjasama.',
                'url' => 'https://drive.google.com/drive/folders/1lMlFjV29gEFPYMLIn36n6VEYf9e8Dd2O?usp=sharing',
                'icon' => '📄',
                'color' => '#9333ea',
                'category' => 'Administration',
                'document_type' => 'google_drive',
            ],
            [
                'name' => 'Drive Dokumentasi',
                'description' => 'Drive dokumentasi Gunung Media.',
                'url' => 'https://drive.google.com/drive/folders/1IUPikkwlcxiZpTMgY9KZYlvh-9opk2hT?usp=sharing',
                'icon' => '📁',
                'color' => '#2563eb',
                'category' => 'Google Drive',
                'document_type' => 'google_drive',
            ],
            [
                'name' => 'Drive Admin',
                'description' => 'Drive dokumen, proposal, dan file penting.',
                'url' => 'https://drive.google.com/drive/folders/11sWuqW0RtdNhu_q5E5ApbEVhp8s2kmL2?usp=sharing',
                'icon' => '🗂️',
                'color' => '#4f46e5',
                'category' => 'Administration',
                'document_type' => 'google_drive',
            ],
            [
                'name' => 'Manajemen Konten',
                'description' => 'Master Spreadsheet Manajemen Konten.',
                'url' => 'https://docs.google.com/spreadsheets/d/1392bfVQKMseFVF307x_Q7W2OoIrD4oiN/edit?usp=sharing&ouid=108295415717680982383&rtpof=true&sd=true',
                'icon' => '🎬',
                'color' => '#db2777',
                'category' => 'Content',
                'document_type' => 'google_sheets',
            ],
            [
                'name' => 'Drive Konten',
                'description' => 'Penyimpanan konten.',
                'url' => 'https://drive.google.com/drive/folders/1cgqMEUW-ngKZaV6BCJ26pRf1sJG93c2m?usp=sharing',
                'icon' => '🎞️',
                'color' => '#be185d',
                'category' => 'Content',
                'document_type' => 'google_drive',
            ],
            [
                'name' => 'GM Computer',
                'description' => 'Dokumen GM Computer dan file terkait penjualan dan service.',
                'url' => 'https://drive.google.com/drive/folders/1-xfTwpssTQq3RFkw_ekjV_du_n0CR8Zx?usp=sharing',
                'icon' => '💻',
                'color' => '#0891b2',
                'category' => 'Sales & Service',
                'document_type' => 'google_drive',
            ],
            [
                'name' => 'GM Course',
                'description' => 'Dokumen untuk bimbel, administrasi pendaftaran, dan lainnya.',
                'url' => 'https://drive.google.com/drive/folders/129K2dvZSoZtF51hjeZDs7gYghhztbR1L?usp=sharing',
                'icon' => '🎓',
                'color' => '#7c3aed',
                'category' => 'Administration',
                'document_type' => 'google_drive',
            ],
            [
                'name' => 'GM Software',
                'description' => 'Dokumen software dan file terkait.',
                'url' => 'https://drive.google.com/drive/folders/1-gmpJdQmt7DQFlPZX9Tb5t5ZJ2z74-la?usp=sharing',
                'icon' => '⚙️',
                'color' => '#475569',
                'category' => 'Administration',
                'document_type' => 'google_drive',
            ],
            [
                'name' => 'SOP',
                'description' => 'Dokumen SOP perusahaan.',
                'url' => 'https://drive.google.com/drive/folders/1Fijl_y6yuR_--SDc0cVF5AmH-lwxGTBB?usp=sharing',
                'icon' => '📘',
                'color' => '#1d4ed8',
                'category' => 'Administration',
                'document_type' => 'google_drive',
            ],
            [
                'name' => 'List Kerja Magang',
                'description' => 'Dokumen kerja peserta magang di Gunung Media.',
                'url' => 'https://docs.google.com/spreadsheets/d/1oN39NI_yCq84TauB51yXONKCfrUeLXOL/edit?usp=sharing&ouid=108295415717680982383&rtpof=true&sd=true',
                'icon' => '🧑‍💻',
                'color' => '#0d9488',
                'category' => 'Internship',
                'document_type' => 'google_sheets',
            ],
            [
                'name' => 'Drive Peserta Magang',
                'description' => 'Dokumen Drive peserta magang di Gunung Media.',
                'url' => 'https://drive.google.com/drive/folders/1E6yaiQCPxGp6JdJKacgh264VM5Ia1Kj6?usp=sharing',
                'icon' => '📂',
                'color' => '#0f766e',
                'category' => 'Internship',
                'document_type' => 'google_drive',
            ],
            [
                'name' => 'Harga Jasa Servis',
                'description' => 'Daftar harga layanan servis di Gunung Media.',
                'url' => 'http://s.id/jasaGM',
                'icon' => '🛠️',
                'color' => '#ea580c',
                'category' => 'Customer',
                'document_type' => 'website',
            ],
            [
                'name' => 'Track Servisan',
                'description' => 'Lacak status perangkat yang sedang diservis.',
                'url' => 'http://pengunjung.gunungmedia.com',
                'icon' => '🔎',
                'color' => '#2563eb',
                'category' => 'Customer',
                'document_type' => 'website',
            ],
            [
                'name' => 'Profil Perusahaan',
                'description' => 'Informasi umum dan profil Gunung Media.',
                'url' => 'http://gunungmedia.com',
                'icon' => '🏢',
                'color' => '#111827',
                'category' => 'Website',
                'document_type' => 'website',
            ],
        ];

        foreach ($legacyLinks as $index => $link) {
            Shortcut::firstOrCreate(
                ['workspace_id' => $workspace->id, 'url' => $link['url']],
                [
                    'user_id' => $user->id,
                    'name' => $link['name'],
                    'description' => $link['description'],
                    'icon' => $link['icon'],
                    'color' => $link['color'],
                    'category' => $link['category'],
                    'type' => 'card',
                    'target' => '_blank',
                    'scope' => 'workspace',
                    'order' => $index,
                    'is_active' => true,
                    'is_favorite' => $index < 6,
                ]
            );

            Document::firstOrCreate(
                ['workspace_id' => $workspace->id, 'url' => $link['url']],
                [
                    'user_id' => $user->id,
                    'name' => $link['name'],
                    'description' => $link['description'],
                    'type' => $link['document_type'],
                    'folder' => $link['category'],
                    'access_status' => 'members_only',
                ]
            );
        }
    }
}
