<?php

namespace App\Support;

/** Narasi dari dokumen "Asesmen Kesiapan Sekolah" milik sekolah. */
class ReadinessGuide
{
    /** Urutan dari yang paling kuat. */
    public const CATEGORIES = [
        'Kesiapan tampak kuat',
        'Kesiapan cukup berkembang',
        'Perlu penguatan',
        'Perlu eksplorasi lebih lanjut',
    ];

    public const CONCLUSIONS = [
        'Kesiapan tampak kuat' => 'Berdasarkan hasil asesmen, kesiapan calon peserta didik memasuki SMP secara umum berada pada kategori Kesiapan Tampak Kuat. Calon peserta didik menunjukkan perilaku kesiapan yang relatif kuat. Sekolah tetap perlu memberikan dukungan umum dan memperhatikan profil pada masing-masing aspek.',
        'Kesiapan cukup berkembang' => 'Berdasarkan hasil asesmen, kesiapan calon peserta didik memasuki SMP secara umum berada pada kategori Kesiapan Cukup Berkembang. Sebagian perilaku pendukung kesiapan sudah tampak. Penguatan dapat diberikan pada aspek yang masih membutuhkan perhatian.',
        'Perlu penguatan' => 'Berdasarkan hasil asesmen, kesiapan calon peserta didik memasuki SMP secara umum berada pada kategori Perlu Penguatan. Beberapa aspek perlu mendapat perhatian dan dikonfirmasi melalui percakapan, observasi, atau informasi pendukung untuk menentukan dukungan yang sesuai.',
        'Perlu eksplorasi lebih lanjut' => 'Berdasarkan hasil asesmen, kesiapan calon peserta didik memasuki SMP secara umum berada pada kategori Perlu Eksplorasi Lebih Lanjut. Sekolah disarankan melakukan pendalaman secara hati-hati melalui percakapan, observasi, atau informasi pendukung untuk memahami kebutuhan dukungan calon peserta didik.',
    ];

    public const ASPECTS = [
        'Kemandirian' => [
            'Kesiapan tampak kuat' => 'Calon peserta didik melaporkan kebiasaan menyiapkan perlengkapan sekolah, mengurus kebutuhan pribadi, berusaha menyelesaikan tugas secara mandiri, dan mengikuti jadwal dengan pengingat yang wajar. Kemandirian dapat terus didukung melalui pemberian tanggung jawab yang sesuai usia.',
            'Kesiapan cukup berkembang' => 'Calon peserta didik telah menunjukkan beberapa kebiasaan mandiri, tetapi mungkin masih membutuhkan pengingat atau dukungan pada situasi tertentu. Penguatan dapat difokuskan pada menyiapkan perlengkapan, mengurus kebutuhan pribadi, dan menyelesaikan tugas secara bertahap.',
            'Perlu penguatan' => 'Jawaban menunjukkan bahwa beberapa kebiasaan kemandirian mungkin belum konsisten. Perlu penguatan melalui latihan tanggung jawab sederhana, rutinitas harian, dan kesempatan menyelesaikan tugas sendiri dengan pendampingan yang wajar.',
            'Perlu eksplorasi lebih lanjut' => 'Jawaban menunjukkan perlunya pendalaman mengenai pengalaman anak dalam mengurus kebutuhan pribadi dan menyelesaikan tanggung jawab. Lakukan percakapan atau observasi untuk mengetahui bentuk bantuan yang biasa diterima dan dukungan yang dibutuhkan.',
        ],
        'Sosial dan Pertemanan' => [
            'Kesiapan tampak kuat' => 'Calon peserta didik melaporkan kesiapan untuk berkenalan dan bekerja sama, mendengarkan pendapat berbeda, menyampaikan ketidaksetujuan dengan sopan, serta meminta maaf ketika melakukan kesalahan. Sikap menghargai teman dapat terus diperkuat dalam kegiatan kelompok.',
            'Kesiapan cukup berkembang' => 'Calon peserta didik menunjukkan sejumlah perilaku sosial yang mendukung hubungan dengan teman, meskipun mungkin masih perlu dukungan dalam situasi perbedaan pendapat atau ketika berinteraksi dengan teman baru. Kegiatan kolaboratif dapat membantu memperkuat keterampilan tersebut.',
            'Perlu penguatan' => 'Beberapa perilaku dalam membangun hubungan yang sehat dengan teman perlu mendapat perhatian, seperti bekerja sama, menghargai perbedaan, berkomunikasi dengan sopan, atau memperbaiki hubungan setelah terjadi kesalahan. Perlu pendampingan dan pengamatan dalam interaksi sehari-hari.',
            'Perlu eksplorasi lebih lanjut' => 'Perlu pendalaman mengenai pengalaman anak dalam berinteraksi, bekerja sama, dan menghadapi perbedaan dengan teman. Lakukan percakapan dan observasi secara netral; jangan menyimpulkan adanya perilaku perundungan atau masalah sosial hanya dari skor ini.',
        ],
        'Pengelolaan Emosi' => [
            'Kesiapan tampak kuat' => 'Calon peserta didik melaporkan upaya menenangkan diri ketika marah atau kecewa, menyampaikan perasaan kepada orang tepercaya, serta menerima masukan tanpa langsung bereaksi marah. Kemampuan ini dapat terus didukung dengan lingkungan yang aman untuk mengungkapkan perasaan.',
            'Kesiapan cukup berkembang' => 'Calon peserta didik telah memiliki beberapa cara untuk mengelola dan menyampaikan perasaan, tetapi pada situasi tertentu mungkin masih membutuhkan waktu atau bantuan untuk kembali tenang. Penguatan dapat dilakukan melalui latihan mengenali emosi dan strategi menenangkan diri.',
            'Perlu penguatan' => 'Pengelolaan emosi tampaknya perlu mendapat perhatian, terutama saat menghadapi kemarahan, kekecewaan, atau teguran. Anak dapat dibantu mengenali pemicu emosi, menyampaikan perasaan dengan aman, dan mencoba strategi untuk menenangkan diri.',
            'Perlu eksplorasi lebih lanjut' => 'Perlu percakapan lebih lanjut untuk memahami bagaimana anak mengalami dan merespons emosi dalam berbagai situasi. Hindari memberi label; gali konteks, dukungan yang tersedia, dan strategi yang selama ini membantu anak.',
        ],
        'Disiplin dan Tanggung Jawab' => [
            'Kesiapan tampak kuat' => 'Calon peserta didik melaporkan kebiasaan berusaha tepat waktu, mengikuti aturan, menjaga barang dan fasilitas bersama, menyelesaikan tanggung jawab, serta mengakui dan memperbaiki kesalahan. Kebiasaan positif ini dapat dipertahankan melalui rutinitas sekolah yang jelas.',
            'Kesiapan cukup berkembang' => 'Calon peserta didik telah menunjukkan sejumlah perilaku disiplin dan bertanggung jawab, tetapi konsistensinya mungkin masih memerlukan pengingat. Penguatan dapat difokuskan pada ketepatan waktu, penyelesaian tugas, dan menjaga barang.',
            'Perlu penguatan' => 'Beberapa kebiasaan disiplin dan tanggung jawab perlu diperkuat. Berikan arahan yang jelas, rutinitas yang konsisten, dan kesempatan untuk berlatih menyelesaikan tanggung jawab serta memperbaiki kesalahan.',
            'Perlu eksplorasi lebih lanjut' => 'Perlu pendalaman mengenai kebiasaan anak dalam mengikuti aturan, menyelesaikan tugas, dan merawat barang. Cari tahu apakah anak memahami harapan, memiliki rutinitas yang mendukung, dan membutuhkan pengingat atau bantuan tertentu.',
        ],
        'Motivasi Belajar' => [
            'Kesiapan tampak kuat' => 'Calon peserta didik melaporkan ketertarikan mempelajari hal baru, berusaha menyelesaikan tugas yang sulit, bertanya atau mencari bantuan saat belum paham, serta mencoba kembali setelah hasil belum memuaskan. Sikap belajar ini dapat didukung dengan tantangan yang sesuai dan umpan balik positif.',
            'Kesiapan cukup berkembang' => 'Calon peserta didik menunjukkan minat dan usaha belajar, tetapi ketekunan atau keberanian meminta bantuan mungkin belum konsisten pada semua situasi. Dorong anak untuk bertanya, membagi tugas menjadi langkah kecil, dan melihat kesalahan sebagai bagian dari belajar.',
            'Perlu penguatan' => 'Motivasi dan ketekunan belajar perlu mendapat dukungan. Penguatan dapat dilakukan dengan membangun tujuan belajar sederhana, memberi apresiasi pada usaha, membantu anak mencari strategi ketika menemui kesulitan, dan membiasakan meminta bantuan.',
            'Perlu eksplorasi lebih lanjut' => 'Perlu pendalaman mengenai pengalaman belajar anak, hal yang menarik minatnya, kesulitan yang dihadapi, serta faktor yang membuatnya bertahan atau menyerah. Hindari menyimpulkan anak tidak berminat belajar hanya dari hasil kuesioner.',
        ],
        'Adaptasi SMP' => [
            'Kesiapan tampak kuat' => 'Calon peserta didik melaporkan kesediaan mencoba kegiatan atau cara belajar baru, mengikuti arahan guru, meminta bantuan ketika mengalami kesulitan, serta belajar bersama teman dengan latar belakang beragam. Hal ini menunjukkan sikap terbuka terhadap lingkungan sekolah yang baru.',
            'Kesiapan cukup berkembang' => 'Calon peserta didik menunjukkan keterbukaan terhadap pengalaman baru, tetapi mungkin masih membutuhkan waktu atau dukungan ketika menghadapi lingkungan, orang, atau cara belajar yang belum dikenal. Pengenalan lingkungan sekolah dan pendampingan awal dapat membantu proses transisi.',
            'Perlu penguatan' => 'Kesiapan menghadapi perubahan lingkungan dan kegiatan baru perlu diperkuat. Berikan informasi yang jelas tentang kegiatan SMP, kesempatan mengenal lingkungan sekolah, serta dorongan untuk bertanya dan meminta bantuan kepada guru.',
            'Perlu eksplorasi lebih lanjut' => 'Perlu pendalaman mengenai hal-hal yang membuat anak merasa ragu menghadapi lingkungan baru dan dukungan yang dapat membantunya merasa aman. Percakapan dan pengenalan lingkungan sekolah dapat membantu memahami kebutuhan adaptasinya.',
        ],
    ];

    public static function aspectNarrative(string $aspect, string $category): ?string
    {
        foreach (self::ASPECTS as $name => $narratives) {
            if (strcasecmp($name, $aspect) === 0) {
                return $narratives[$category] ?? null;
            }
        }

        return null;
    }
}
