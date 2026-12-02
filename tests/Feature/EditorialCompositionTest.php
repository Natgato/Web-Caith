<?php
namespace Tests\Feature;

use App\Models\{Consent, EditorialAsset, Page, Testimonial, User};
use App\Services\CommunityText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB, Storage};
use Tests\TestCase;

class EditorialCompositionTest extends TestCase
{
    use RefreshDatabase;
    public function test_report_template_keeps_unused_images_private_and_validates_image_roles(): void
    {
        Storage::fake('local');$admin=User::factory()->create(['is_admin'=>true]);$first=$this->upload($admin);$unused=$this->upload($admin);
        $layout=json_decode($this->layout($first),true);$layout['version']=2;$layout['template']='reportaje-caith';
        $layout['heading']=['x'=>0,'y'=>340,'width'=>62,'size'=>96,'font'=>'Cormorant Garamond','align'=>'left','layer'=>'front','color'=>'wine','italicText'=>'juntas.'];
        $layout['report']=['heroId'=>$first,'secondaryId'=>null,'footerId'=>null,'byline'=>'Firma de prueba','sectionLabel'=>'Comunidad','dropCap'=>true];
        $extra=$layout['images'][0];$extra['id']=$unused;$extra['alt']='Imagen de biblioteca privada sin usar';$layout['images'][]=$extra;
        $payload=['title'=>'Aprender juntas.','slug'=>'reportaje-plantilla','body'=>'Un reportaje suficientemente largo para la prueba de publicación.','source'=>'Procedencia ficticia','is_provisional'=>0,'status'=>'published','publication_reviewed'=>1,'editorial_layout'=>json_encode($layout)];
        $this->post('/admin/contenidos/paginas',$payload)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('editorial_asset_links',['asset_id'=>$first]);$this->assertDatabaseMissing('editorial_asset_links',['asset_id'=>$unused]);
        $this->app['auth']->forgetGuards();$this->get('/composicion/imagen/'.$first)->assertOk();$this->get('/composicion/imagen/'.$unused)->assertNotFound();
        $this->get('/paginas/reportaje-plantilla')->assertOk()->assertDontSee('Imagen de biblioteca privada sin usar');
        $this->actingAs($admin);$layout['report']['heroId']=99999;
        $this->put('/admin/contenidos/paginas/'.Page::firstOrFail()->id,[...$payload,'editorial_layout'=>json_encode($layout)])->assertSessionHasErrors('editorial_layout');
    }
    public function test_report_sections_crops_and_heading_survive_submission_and_are_validated(): void
    {
        Storage::fake('local');$owner=User::factory()->create();$id=$this->upload($owner);
        $layout=json_decode($this->layout($id),true);$layout['version']=2;
        $layout['subtitle']='Subtítulo de un reportaje de prueba';$layout['headerHeight']=350;$layout['columns']=2;
        $layout['heading']=['x'=>20,'y'=>50,'width'=>70,'size'=>64,'font'=>'Cormorant Garamond','align'=>'left','layer'=>'front','color'=>'wine'];
        $layout['images'][0]+=['crop'=>'arch','focusX'=>40,'focusY'=>60,'caption'=>'Imagen conceptual de prueba','credit'=>'Autoría ficticia'];
        $layout['sections']=[['id'=>(string)\Illuminate\Support\Str::uuid(),'title'=>'Aprender en comunidad','body'=>'Una sección suficientemente larga para enviar el reportaje sin texto inicial.','kind'=>'text','columns'=>2]];
        $payload=['action'=>'submit','title'=>'Reportaje de prueba','public_name'=>'Firma ficticia','allow_text'=>1,'allow_image'=>1,'editorial_layout'=>json_encode($layout)];
        $this->post('/cuenta/testimonio/editor',$payload)->assertSessionHasNoErrors();$story=Testimonial::firstOrFail();
        $this->assertEquals($layout,$story->editorial_layout);
        $version=json_decode(DB::table('editorial_versions')->first()->document,true);$this->assertEquals($layout,$version['layout']);$this->assertSame('pretext-1.0.0/caith-2',$version['engine']);
        $this->actingAs(User::factory()->create(['is_admin'=>true]))->get('/admin/contenidos/testimonios/'.$story->id.'/vista')->assertOk()->assertSee('Aprender en comunidad');
        $this->actingAs($owner);$layout['images'][0]['crop']='url(https://example.test)';
        $this->post('/cuenta/testimonio/editor',[...$payload,'action'=>'draft','editorial_layout'=>json_encode($layout)])->assertSessionHasErrors();
        $this->assertSame(1,Testimonial::count());
    }
    private function upload(User $user): int
    {
        return $this->actingAs($user)->postJson('/composicion/imagenes', [
            'alt' => 'Ilustración conceptual de prueba',
            'image' => UploadedFile::fake()->createWithContent('imagen.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l9sAAAAASUVORK5CYII=')),
        ])->assertCreated()->json('id');
    }
    private function layout(int $id): string
    {
        return json_encode(['version' => 1, 'font' => 'Barlow', 'size' => 16, 'images' => [['id' => $id, 'alt' => 'Ilustración conceptual', 'x' => 30, 'y' => 120, 'width' => 42, 'padding' => 14, 'wrap' => 'alpha']]]);
    }
    public function test_submission_keeps_composition_and_copy_does_not_change_reviewed_version(): void
    {
        Storage::fake('local');$owner=User::factory()->create();$id=$this->upload($owner);$layout=$this->layout($id);
        $payload=['action'=>'submit','title'=>'Historia editorial de prueba','body'=>str_repeat('Un texto de prueba para revisar. ',4),'public_name'=>'Firma de prueba','allow_text'=>1,'allow_image'=>1,'editorial_layout'=>$layout];
        $this->post('/cuenta/testimonio/editor',$payload)->assertSessionHasNoErrors();$story=Testimonial::firstOrFail();$version=CommunityText::reviewVersion($story);
        $this->assertEquals(json_decode($layout,true),$story->editorial_layout);
        $this->assertDatabaseHas('editorial_versions',['record_type'=>'testimonials','record_id'=>$story->id,'event'=>'submitted']);
        $snapshot=DB::table('editorial_versions')->first()->document;
        $this->post('/cuenta/testimonio/editor/'.$story->id,[...$payload,'action'=>'draft','body'=>'Intento de cambiar la versión enviada.','draft_version'=>$version])->assertSessionHasErrors('body');
        $this->assertSame($version,CommunityText::reviewVersion($story->refresh()));
        $this->post('/cuenta/testimonio/'.$story->id.'/copia')->assertRedirect();$copy=Testimonial::latest('id')->first();
        $this->assertNotEquals($story->id,$copy->id);$this->assertSame('draft',$copy->status);$this->assertEquals($story->editorial_layout,$copy->editorial_layout);
        $this->assertSame($snapshot,DB::table('editorial_versions')->first()->document);
        $this->get('/cuenta/testimonio/editor/'.$copy->id)->assertOk()->assertSee('data-composition',false);
        $this->actingAs(User::factory()->create())->get('/composicion/imagen/'.$id)->assertNotFound();
        $this->post('/cuenta/testimonio/editor',[...$payload,'action'=>'draft'])->assertSessionHasErrors('editorial_layout');
        $this->actingAs(User::factory()->create(['is_admin'=>true]))->get('/admin/contenidos/testimonios/'.$story->id.'/vista')->assertOk()->assertSee('Versión enviada');
    }
    public function test_publication_authorization_and_withdrawal_apply_to_every_composition_image(): void
    {
        Storage::fake('local');$owner=User::factory()->create();$id=$this->upload($owner);
        $this->post('/cuenta/testimonio/editor',['action'=>'submit','title'=>'Historia con imágenes','body'=>str_repeat('Texto editorial de prueba. ',4),'public_name'=>'Firma','allow_text'=>1,'allow_image'=>1,'editorial_layout'=>$this->layout($id)])->assertSessionHasNoErrors();
        $story=Testimonial::firstOrFail();$admin=User::factory()->create(['is_admin'=>true]);
        Storage::disk('local')->put('evidencia.pdf','%PDF-1.4 prueba');
        Consent::create(['testimonial_id'=>$story->id,'details'=>'Evidencia ficticia','allow_text'=>true,'allow_image'=>false,'involves_minor'=>false,'guardian_verified'=>false,'granted_at'=>today(),'evidence_path'=>'evidencia.pdf','reviewed_at'=>now(),'reviewer_id'=>$admin->id]);
        $payload=['status'=>'published','publication_reviewed'=>1,'review_version'=>CommunityText::reviewVersion($story)];
        $this->actingAs($admin)->put('/admin/contenidos/testimonios/'.$story->id,$payload)->assertSessionHasErrors('status');
        $this->post('/admin/testimonios/'.$story->id.'/consentimiento', [
            'details'=>'Autorización ficticia para comprobar todas las imágenes de la composición.',
            'allow_text'=>1,'allow_image'=>1,'involves_minor'=>0,'guardian_verified'=>0,'granted_at'=>today()->toDateString(),
            'consent_reviewed'=>1,'review_version'=>CommunityText::reviewVersion($story),
            'evidence'=>UploadedFile::fake()->createWithContent('permiso.pdf',"%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n%%EOF"),
        ])->assertSessionHasNoErrors();
        $this->put('/admin/contenidos/testimonios/'.$story->id,$payload)->assertSessionHasNoErrors();
        $this->app['auth']->forgetGuards();$this->get('/composicion/imagen/'.$id)->assertOk();
        $this->get('/historias/'.$story->slug)->assertOk()->assertSee('data-composition',false);
        $this->actingAs($owner)->post('/cuenta/testimonio/'.$story->id.'/retirar',['confirm'=>1])->assertRedirect();
        $this->app['auth']->forgetGuards();$this->get('/composicion/imagen/'.$id)->assertNotFound();
    }
    public function test_admin_can_save_and_publish_page_with_validated_layout_and_preview(): void
    {
        Storage::fake('local');$admin=User::factory()->create(['is_admin'=>true]);$id=$this->upload($admin);
        $payload=['title'=>'Página de prueba','slug'=>'pagina-composicion','body'=>str_repeat('Texto de página editorial. ',4),'source'=>'Fuente de prueba','is_provisional'=>0,'status'=>'published','publication_reviewed'=>1,'editorial_layout'=>$this->layout($id)];
        $this->post('/admin/contenidos/paginas',$payload)->assertSessionHasNoErrors();$page=Page::firstOrFail();
        $this->get('/admin/contenidos/paginas')->assertOk()->assertSee('Ir a la página')->assertSee('+');
        $this->get('/admin/contenidos/paginas/'.$page->id.'/vista')->assertOk();
        $this->get('/paginas/pagina-composicion')->assertOk()->assertSee('data-composition',false);
        $layout=json_decode($this->layout($id),true);$layout['images'][0]['x']=1000;
        $this->put('/admin/contenidos/paginas/'.$page->id,[...$payload,'editorial_layout'=>json_encode($layout)])->assertSessionHasErrors();
        $this->assertSame(30,$page->refresh()->editorial_layout['images'][0]['x']);
    }
}
