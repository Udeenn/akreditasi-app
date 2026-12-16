<?php

namespace Tests\Support;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KohaSchemaSeeder
{
    public static function bootAndSeed(): void
    {
        $mysqlSchema = Schema::connection('mysql');
        $mysql2Schema = Schema::connection('mysql2');
        $satelliteSchema = Schema::connection('satellite');

        foreach ([
            'local_eprodi',
            'borrowers',
            'borrower_attributes',
            'authorised_values',
            'biblio',
            'biblioitems',
            'biblio_metadata',
            'items',
            'statistics',
            'issues',
            'old_issues',
        ] as $tbl) {
            $mysqlSchema->dropIfExists($tbl);
        }

        foreach (['visitorhistory', 'visitorcorner'] as $tbl) {
            $satelliteSchema->dropIfExists($tbl);
        }

        if (! $mysqlSchema->hasTable('users')) {
            $mysqlSchema->create('users', function (Blueprint $table) {
                $table->id();
                $table->string('cas_username')->nullable()->unique();
                $table->integer('koha_patron_id')->nullable();
                $table->string('name');
                $table->string('email')->nullable();
                $table->string('categorycode')->nullable();
                $table->enum('role', ['librarian', 'patron'])->default('patron');
                $table->string('cardnumber')->nullable();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password');
                $table->rememberToken();
                $table->timestamps();
            });
        } else {
            DB::connection('mysql')->table('users')->delete();
        }

        if (! $mysqlSchema->hasTable('activity_logs')) {
            $mysqlSchema->create('activity_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('username')->nullable();
                $table->string('user_name')->nullable();
                $table->string('user_role', 20)->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('method', 10)->default('GET');
                $table->string('url', 500);
                $table->string('route_name')->nullable();
                $table->text('user_agent')->nullable();
                $table->smallInteger('status_code')->nullable();
                $table->timestamps();
            });
        } else {
            DB::connection('mysql')->table('activity_logs')->delete();
        }

        $mysqlSchema->create('local_eprodi', function (Blueprint $table) {
            $table->string('kode_prodi')->primary();
            $table->string('nama_prodi')->nullable();
        });

        $satelliteSchema->create('visitorhistory', function (Blueprint $table) {
            $table->id();
            $table->string('cardnumber')->nullable();
            $table->dateTime('visittime');
            $table->string('location')->nullable();
        });

        $satelliteSchema->create('visitorcorner', function (Blueprint $table) {
            $table->id();
            $table->string('cardnumber')->nullable();
            $table->dateTime('visittime');
            $table->string('notes')->nullable();
        });

        $mysql2Schema->create('borrowers', function (Blueprint $table) {
            $table->integer('borrowernumber')->primary();
            $table->string('cardnumber')->nullable();
            $table->string('firstname')->nullable();
            $table->string('surname')->nullable();
            $table->string('categorycode')->nullable();
            $table->string('branchcode')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->date('dateenrolled')->nullable();
            $table->date('dateexpiry')->nullable();
        });

        $mysql2Schema->create('borrower_attributes', function (Blueprint $table) {
            $table->integer('borrowernumber');
            $table->string('code');
            $table->string('attribute')->nullable();
        });

        $mysql2Schema->create('authorised_values', function (Blueprint $table) {
            $table->id();
            $table->string('category');
            $table->string('authorised_value');
            $table->string('lib')->nullable();
            $table->string('lib_opac')->nullable();
        });

        $mysql2Schema->create('biblio', function (Blueprint $table) {
            $table->integer('biblionumber')->primary();
            $table->string('title')->nullable();
            $table->string('author')->nullable();
            $table->text('notes')->nullable();
            $table->dateTime('datecreated')->nullable();
        });

        $mysql2Schema->create('biblioitems', function (Blueprint $table) {
            $table->integer('biblioitemnumber')->primary();
            $table->integer('biblionumber');
            $table->string('cn_class')->nullable();
            $table->string('isbn')->nullable();
            $table->string('issn')->nullable();
            $table->string('publishercode')->nullable();
            $table->string('publicationyear')->nullable();
            $table->string('place')->nullable();
            $table->string('pages')->nullable();
            $table->string('itemtype')->nullable();
            $table->text('url')->nullable();
        });

        $mysql2Schema->create('biblio_metadata', function (Blueprint $table) {
            $table->integer('biblionumber');
            $table->string('format')->default('marcxml');
            $table->longText('metadata')->nullable();
        });

        $mysql2Schema->create('items', function (Blueprint $table) {
            $table->integer('itemnumber')->primary();
            $table->integer('biblionumber');
            $table->integer('biblioitemnumber');
            $table->string('barcode')->nullable();
            $table->string('itemcallnumber')->nullable();
            $table->string('itype')->nullable();
            $table->string('ccode')->nullable();
            $table->string('homebranch')->nullable();
            $table->string('holdingbranch')->nullable();
            $table->string('location')->nullable();
            $table->date('dateaccessioned')->nullable();
            $table->integer('damaged')->default(0);
            $table->integer('itemlost')->default(0);
            $table->integer('withdrawn')->default(0);
            $table->string('stocknumber')->nullable();
            $table->text('itemnotes')->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->integer('issues')->default(0);
        });

        $mysql2Schema->create('statistics', function (Blueprint $table) {
            $table->id();
            $table->dateTime('datetime');
            $table->string('branch')->nullable();
            $table->decimal('value', 10, 2)->default(0);
            $table->string('type');
            $table->string('other')->nullable();
            $table->integer('itemnumber')->nullable();
            $table->string('itemtype')->nullable();
            $table->string('location')->nullable();
            $table->integer('borrowernumber')->nullable();
            $table->string('ccode')->nullable();
        });

        $mysql2Schema->create('issues', function (Blueprint $table) {
            $table->integer('issue_id')->primary();
            $table->integer('borrowernumber');
            $table->integer('itemnumber');
            $table->dateTime('issuedate');
            $table->dateTime('date_due');
            $table->dateTime('returndate')->nullable();
            $table->dateTime('lastreneweddate')->nullable();
            $table->string('branchcode')->nullable();
            $table->integer('renewals_count')->default(0);
            $table->integer('auto_renew')->default(0);
            $table->dateTime('timestamp')->nullable();
        });

        $mysql2Schema->create('old_issues', function (Blueprint $table) {
            $table->integer('issue_id')->primary();
            $table->integer('borrowernumber');
            $table->integer('itemnumber');
            $table->dateTime('issuedate');
            $table->dateTime('returndate')->nullable();
            $table->string('branchcode')->nullable();
        });

        self::seedSampleData();
        Cache::flush();
    }

    private static function seedSampleData(): void
    {
        $satellite = DB::connection('satellite');
        $mysql2 = DB::connection('mysql2');

        $mysql2->table('authorised_values')->insert([
            ['category' => 'PRODI', 'authorised_value' => 'L200', 'lib' => 'S1 - Teknik Informatika (L200)', 'lib_opac' => 'L200'],
            ['category' => 'PRODI', 'authorised_value' => 'A510', 'lib' => 'S1 - PGSD (A510)', 'lib_opac' => 'A510'],
            ['category' => 'CCODE', 'authorised_value' => 'FIKSI', 'lib' => 'Koleksi Fiksi', 'lib_opac' => 'FIKSI'],
            ['category' => 'CCODE', 'authorised_value' => 'NONFIKSI', 'lib' => 'Koleksi Non-Fiksi', 'lib_opac' => 'NONFIKSI'],
        ]);

        $mysql2->table('borrowers')->insert([
            [
                'borrowernumber' => 101,
                'cardnumber' => 'L200230001',
                'firstname' => 'Budi',
                'surname' => 'Santoso',
                'categorycode' => 'STD1',
                'branchcode' => 'PUSAT',
                'email' => 'l200230001@student.ums.ac.id',
                'phone' => '08123456789',
            ],
            [
                'borrowernumber' => 102,
                'cardnumber' => 'TC001001',
                'firstname' => 'Dr. Siti',
                'surname' => 'Aminah',
                'categorycode' => 'TC1',
                'branchcode' => 'PUSAT',
                'email' => 'siti@ums.ac.id',
                'phone' => '08129876543',
            ],
        ]);

        $mysql2->table('borrower_attributes')->insert([
            ['borrowernumber' => 101, 'code' => 'PRODI', 'attribute' => 'L200'],
            ['borrowernumber' => 102, 'code' => 'PRODI', 'attribute' => 'A510'],
        ]);

        $satellite->table('visitorhistory')->insert([
            ['cardnumber' => 'L200230001', 'visittime' => date('Y') . '-03-10 09:00:00', 'location' => 'pusat'],
            ['cardnumber' => 'TC001001', 'visittime' => date('Y') . '-03-10 10:00:00', 'location' => 'fk'],
        ]);
        $satellite->table('visitorcorner')->insert([
            ['cardnumber' => 'L200230001', 'visittime' => date('Y') . '-03-10 11:00:00', 'notes' => 'pusat'],
        ]);

        $bibs = [
            [1, 'Algoritma & Struktur Data', 'Cormen', 'BK', '005.1 COR a', 'BC-BK-001', 'NONFIKSI'],
            [2, 'E-Book Cloud Native', 'Burns', 'EB', '004.6 BUR c', 'BC-EB-001', 'NONFIKSI'],
            [3, 'Jurnal Informatika Nusantara', 'Tim Editorial', 'JR', '004.05 JUR', 'BC-JR-001', 'NONFIKSI'],
            [4, 'E-Journal AI Quarterly', 'Research Org', 'EJ', '006.3 EJR', 'BC-EJ-001', 'NONFIKSI'],
            [5, 'Prosiding Seminar Nasional TI', 'UMS Press', 'PR', '004.06 PRO', 'BC-PR-001', 'NONFIKSI'],
            [6, 'Ensiklopedia Sains Modern', 'Pustaka Ref', 'REF', 'R 503 ENS', 'BC-RF-001', 'NONFIKSI'],
            [7, 'Majalah Kampus Edisi 12', 'Redaksi', 'MAJ', '050 MAJ', 'BC-MJ-001', 'FIKSI'],
        ];

        foreach ($bibs as [$id, $title, $author, $itype, $callnum, $barcode, $ccode]) {
            $mysql2->table('biblio')->insert([
                'biblionumber' => $id,
                'title' => $title,
                'author' => $author,
                'datecreated' => date('Y') . '-01-15 08:00:00',
            ]);
            $mysql2->table('biblioitems')->insert([
                'biblioitemnumber' => $id,
                'biblionumber' => $id,
                'isbn' => '978-602-000-' . $id,
                'publishercode' => 'UMS Press',
                'publicationyear' => date('Y'),
                'itemtype' => $itype,
                'url' => $itype === 'EB' || $itype === 'EJ' ? 'https://repo.ums.ac.id/' . $id : null,
            ]);
            $mysql2->table('biblio_metadata')->insert([
                'biblionumber' => $id,
                'format' => 'marcxml',
                'metadata' => '<record></record>',
            ]);
            $mysql2->table('items')->insert([
                'itemnumber' => $id,
                'biblionumber' => $id,
                'biblioitemnumber' => $id,
                'barcode' => $barcode,
                'itemcallnumber' => $callnum,
                'itype' => $itype,
                'ccode' => $ccode,
                'homebranch' => 'PUSAT',
                'holdingbranch' => 'PUSAT',
                'dateaccessioned' => date('Y') . '-02-01',
                'damaged' => 0,
                'itemlost' => 0,
                'withdrawn' => 0,
            ]);
        }

        $mysql2->table('statistics')->insert([
            ['datetime' => date('Y') . '-03-10 09:30:00', 'branch' => 'PUSAT', 'type' => 'issue', 'itemnumber' => 1, 'itemtype' => 'BK', 'borrowernumber' => 101, 'ccode' => 'NONFIKSI'],
            ['datetime' => date('Y') . '-03-10 10:30:00', 'branch' => 'PUSAT', 'type' => 'renew', 'itemnumber' => 1, 'itemtype' => 'BK', 'borrowernumber' => 101, 'ccode' => 'NONFIKSI'],
            ['datetime' => date('Y') . '-03-10 11:30:00', 'branch' => 'PUSAT', 'type' => 'issue', 'itemnumber' => 1, 'itemtype' => 'BK', 'borrowernumber' => 102, 'ccode' => 'NONFIKSI'],
            ['datetime' => date('Y') . '-03-10 13:00:00', 'branch' => 'PUSAT', 'type' => 'return', 'itemnumber' => 7, 'itemtype' => 'MAJ', 'borrowernumber' => 102, 'ccode' => 'FIKSI'],
            ['datetime' => date('Y') . '-03-10 14:00:00', 'branch' => 'PUSAT', 'type' => 'localuse', 'itemnumber' => 1, 'itemtype' => 'BK', 'borrowernumber' => 101, 'ccode' => 'NONFIKSI'],
        ]);

        $mysql2->table('issues')->insert([
            [
                'issue_id' => 1,
                'borrowernumber' => 101,
                'itemnumber' => 1,
                'issuedate' => date('Y') . '-03-10 09:30:00',
                'date_due' => date('Y-m-d H:i:s', strtotime('-2 days')),
                'branchcode' => 'PUSAT',
                'renewals_count' => 1,
            ],
        ]);
    }

    public static function makeUser(string $role = 'librarian'): User
    {
        $user = new User([
            'cas_username' => $role === 'librarian' ? 'admin_librarian' : 'student_member',
            'koha_patron_id' => $role === 'librarian' ? 102 : 101,
            'name' => $role === 'librarian' ? 'Pustakawan Admin' : 'Mahasiswa Biasa',
            'email' => $role . '@ums.ac.id',
            'role' => $role,
            'categorycode' => $role === 'librarian' ? 'LIBRARIAN' : 'STD1',
            'cardnumber' => $role === 'librarian' ? 'LIB001' : 'L200230001',
            'password' => bcrypt('secret'),
        ]);
        $user->id = $role === 'librarian' ? 1 : 2;
        $user->exists = true;

        return $user;
    }
}
