<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\User;
use App\Services\DemoAccess;
use App\Services\EditorialService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CaithPagesSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Estas páginas de presentación requieren un entorno local o testing.');
        }

        app(DemoAccess::class)->ensureAccount();
        $admin = User::where('email', config('caith.demo_email'))->where('is_admin', true)->firstOrFail();
        $pages = [
            [
                'title' => 'Qué significa CAITH', 'slug' => 'que-significa-caith',
                'body' => "CAITH significa Centro de Apoyo Integral a las Trabajadoras del Hogar. Casa CAITH está en Cusco y es uno de los programas del Centro Yanapanakusun. Su trayectoria está vinculada al cuidado, la educación y la defensa de los derechos de niñas, adolescentes y jóvenes.\n\nLa casa nació en 1994 como respuesta a las dificultades que enfrentaban jóvenes que llegaban de comunidades rurales para trabajar en hogares. La escucha y los encuentros permitieron reconocer necesidades de protección, continuidad educativa y acompañamiento.\n\nEn 2001 se constituyó el Centro Yanapanakusun, ampliando el trabajo hacia comunidades rurales y acciones de prevención. Casa CAITH y el Centro forman parte de una misma trayectoria, con momentos de origen distintos.",
                'note_title' => 'Dos momentos de una misma historia',
                'note_body' => '1994: nacimiento de Casa CAITH. 2001: constitución del Centro Yanapanakusun. Distinguir ambas fechas ayuda a comprender la evolución del proyecto.',
            ],
            [
                'title' => 'Acogida y convivencia', 'slug' => 'acogida-y-convivencia',
                'body' => "La acogida en Casa CAITH se relaciona con ofrecer protección, escucha y vínculos de confianza. El acompañamiento considera las necesidades de cada niña, adolescente o joven y busca fortalecer su seguridad y su capacidad de participar en las decisiones de su vida.\n\nLa convivencia cotidiana también forma parte del proceso educativo. Compartir responsabilidades, respetar a otras personas y construir acuerdos son oportunidades para aprender a cuidarse y cuidar el espacio común.\n\nLos materiales institucionales describen trabajo con familias, egresadas, comunidades e instituciones educativas. El fortalecimiento de los vínculos familiares se acompaña cuando las condiciones lo permiten, respetando la identidad cultural y la situación de cada persona.",
                'note_title' => 'El cuidado también está en lo cotidiano',
                'note_body' => 'La escucha, las responsabilidades compartidas y las relaciones de respeto forman parte del acompañamiento. Esta descripción no constituye una convocatoria ni confirma disponibilidad de plazas.',
            ],
            [
                'title' => 'Aprender para una vida autónoma', 'slug' => 'aprender-para-una-vida-autonoma',
                'body' => "La educación en Casa CAITH comprende la continuidad de los estudios y los aprendizajes para la vida. El acompañamiento educativo incluye orientación y apoyo según las necesidades y posibilidades de cada joven.\n\nLos materiales recogen experiencias de formación en cocina, repostería, tejido, costura y hotelería, junto con actividades culturales, teatro, fotografía y comunicación. Estas referencias describen la trayectoria de la institución; no son una oferta actual de talleres o inscripciones.\n\nFortalecer la autonomía significa reconocer capacidades, tomar decisiones y construir un proyecto de vida propio. El conocimiento de los derechos, las habilidades para la vida independiente y las redes de apoyo forman parte de ese proceso.",
                'note_title' => 'Qué entendemos por autonomía',
                'note_body' => 'Es la capacidad de decidir sobre la propia vida, reconocer los derechos y desarrollar herramientas para participar en la comunidad y acceder a una vida y un trabajo dignos.',
            ],
        ];

        DB::transaction(function () use ($pages, $admin) {
            foreach ($pages as $index => $data) {
                if (Page::where('slug', $data['slug'])->exists()) {
                    continue;
                }
                app(EditorialService::class)->save('paginas', new Page, $data + [
                    'source' => 'Casa CAITH y el Centro Yanapanakusun: recopilación institucional facilitada para el proyecto, ampliada con grabaciones del 4 de noviembre de 2026. Síntesis pendiente de validación institucional.',
                    'sort_order' => $index + 1, 'status' => 'published', 'is_provisional' => true,
                ], $admin);
            }
        });
    }
}
