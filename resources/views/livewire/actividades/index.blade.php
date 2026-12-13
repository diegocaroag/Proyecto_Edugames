<?php

use App\Models\ActividadEvaluativa;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new #[Layout('components.layouts.auth')] class extends Component {
    use WithFileUploads;

    public bool $mostrarFormulario = false;
    public bool $menuAbierto = false;

    public ?int $codigo_actividad = null;
    public string $nombre_actividad = '';
    public string $tipo_actividad = 'Gamificada';
    public string $codigo_asignatura = '';
    public string $id_docente = '';

    // Configuración y estilo visual
    public string $descripcion = '';
    public string $dificultad = 'Media';
    public int $puntos_por_pregunta = 10;
    public string $dinamica_gamificada = 'emociones_opuestos';
    public string $sonido_error = 'error';

    // Lectura y escenas para Taller
    public string $titulo_lectura = '';
    public string $texto_lectura = '';
    public string $escenas_animacion = '';

    // Constructor interactivo de retos / preguntas
    public ?int $editandoIndicePregunta = null;
    public string $nuevaPregunta = '';
    public string $pistaVisual = '';

    public string $opcionA = '';
    public string $emojiA = '😢';
    public string $sonidoA = 'acorde';

    public string $opcionB = '';
    public string $emojiB = '😄';
    public string $sonidoB = 'campana';

    public string $opcionC = '';
    public string $emojiC = '😠';
    public string $sonidoC = 'moneda';

    public string $opcionD = '';
    public string $emojiD = '😌';
    public string $sonidoD = 'pop';

    public string $respuestaCorrecta = 'A';
    public string $retroalimentacion = '';
    public array $preguntas = [];

    // Selector de imagen de la actividad
    public string $modoImagen = 'preset';
    public string $imagenPreset = 'libritoAct.png';
    public $imagenSubida = null;
    public ?string $imagenGuardadaUrl = null;

    public string $buscar = '';
    public string $filtroTipo = '';
    public string $mensaje = '';

    public function ilustracionesDisponibles(): array
    {
        return [
            ['archivo' => 'libritoAct.png', 'nombre' => 'Libro'],
            ['archivo' => 'cohete.png', 'nombre' => 'Cohete'],
            ['archivo' => 'edm.png', 'nombre' => 'EDU'],
            ['archivo' => 'Trofeo.png', 'nombre' => 'Trofeo'],
        ];
    }

    public function opcionesSonidoFicha(): array
    {
        return [
            'pop' => '1 · Burbuja Pop',
            'moneda' => '2 · Moneda / Brillo',
            'campana' => '3 · Campana Mágica',
            'acorde' => '4 · Acorde Alegre',
        ];
    }

    public function cargarPlantillaEjemplo(string $clave): void
    {
        if ($clave === 'emociones') {
            $this->nombre_actividad = 'Palabras Mágicas: Emociones y Opuestos';
            $this->tipo_actividad = 'Gamificada';
            $this->dinamica_gamificada = 'emociones_opuestos';
            $this->descripcion = 'Cada ficha tiene su sonido. ¡Elige la emoción opuesta correcta!';
            $this->nuevaPregunta = '¿Qué es lo contrario a felicidad?';
            $this->pistaVisual = '😊 ↔ ?';
            $this->emojiA = '😢';
            $this->opcionA = 'Tristeza';
            $this->sonidoA = 'acorde';
            $this->emojiB = '😄';
            $this->opcionB = 'Alegría';
            $this->sonidoB = 'campana';
            $this->emojiC = '😠';
            $this->opcionC = 'Enojo';
            $this->sonidoC = 'moneda';
            $this->emojiD = '😌';
            $this->opcionD = 'Calma';
            $this->sonidoD = 'pop';
            $this->respuestaCorrecta = 'A';
            $this->retroalimentacion = '¡Súper! Tristeza es lo opuesto a felicidad.';
        } elseif ($clave === 'abecedario') {
            $this->nombre_actividad = 'Abecedario Mágico: Letras y Palabras';
            $this->tipo_actividad = 'Gamificada';
            $this->dinamica_gamificada = 'abecedario';
            $this->descripcion = 'Toca la ficha con la letra inicial correcta y escucha su sonido.';
            $this->nuevaPregunta = '¿Cuál empieza con la letra A?';
            $this->pistaVisual = 'Letra A';
            $this->emojiA = '✈️';
            $this->opcionA = 'Avión';
            $this->sonidoA = 'campana';
            $this->emojiB = '⛵';
            $this->opcionB = 'Barco';
            $this->sonidoB = 'pop';
            $this->emojiC = '🐱';
            $this->opcionC = 'Gato';
            $this->sonidoC = 'moneda';
            $this->emojiD = '☀️';
            $this->opcionD = 'Sol';
            $this->sonidoD = 'acorde';
            $this->respuestaCorrecta = 'A';
            $this->retroalimentacion = '¡Genial! A de Avión.';
        } elseif ($clave === 'cuento') {
            $this->nombre_actividad = 'Taller: Caperucita Roja';
            $this->tipo_actividad = 'Taller';
            $this->imagenPreset = 'libritoAct.png';
            $this->modoImagen = 'preset';
            $this->descripcion = 'Abre el libro, recorre las escenas con atención y responde.';
            $this->titulo_lectura = 'Caperucita Roja';
            $this->texto_lectura = 'Este es un cuento. Tienes que prestar mucha atención, ya que si no lo haces, quizás te vaya mal. Caperucita Roja camina por el bosque con una canasta para su abuelita.';
            $this->escenas_animacion = "⚠️ Este es un cuento: presta mucha atención para que no te vaya mal.\n🧺 Caperucita Roja camina por el bosque llevando una canasta para su abuelita.\n🐺 En el camino aparece el lobo y le pregunta hacia dónde va.\n🏡 Caperucita llega a la casa de su abuelita.";
            $this->nuevaPregunta = '¿Qué llevaba Caperucita para su abuelita?';
            $this->pistaVisual = 'Cuento';
            $this->emojiA = '🧺';
            $this->opcionA = 'Una canasta';
            $this->sonidoA = 'acorde';
            $this->emojiB = '🚲';
            $this->opcionB = 'Una bicicleta';
            $this->sonidoB = 'pop';
            $this->emojiC = '🎈';
            $this->opcionC = 'Un globo';
            $this->sonidoC = 'moneda';
            $this->emojiD = '🎸';
            $this->opcionD = 'Una guitarra';
            $this->sonidoD = 'campana';
            $this->respuestaCorrecta = 'A';
            $this->retroalimentacion = '¡Muy bien! Prestaste atención: llevaba una canasta.';
        }
    }

    private function mapaDetalles(): array
    {
        $mapa = Cache::get('edugames_act_detalles', []);

        return is_array($mapa) ? $mapa : [];
    }

    private function guardarDetallesActividad(int $codigo, array $data): void
    {
        $mapa = $this->mapaDetalles();
        $mapa[$codigo] = $data;
        Cache::forever('edugames_act_detalles', $mapa);

        $imgMapa = Cache::get('edugames_act_imagenes', []);
        if (! is_array($imgMapa)) {
            $imgMapa = [];
        }
        if (! empty($data['imagen_url'])) {
            $imgMapa[$codigo] = $data['imagen_url'];
            Cache::forever('edugames_act_imagenes', $imgMapa);
        }
    }

    private function obtenerDetallesActividad(int $codigo): array
    {
        $mapa = $this->mapaDetalles();
        $imgMapa = Cache::get('edugames_act_imagenes', []);

        $det = $mapa[$codigo] ?? [];
        if (empty($det['imagen_url']) && is_array($imgMapa) && ! empty($imgMapa[$codigo])) {
            $det['imagen_url'] = $imgMapa[$codigo];
        }

        $preguntas = is_array($det['preguntas'] ?? null) ? $det['preguntas'] : [];

        if (empty($preguntas) && Schema::hasTable('pregunta') && Schema::hasTable('opcion_respuesta')) {
            $pkPreg = Schema::hasColumn('pregunta', 'codigo_pregunta') ? 'codigo_pregunta' : 'id';
            $filasPreg = DB::table('pregunta')
                ->where('codigo_actividad', $codigo)
                ->orderBy($pkPreg)
                ->get();

            $sonidosCiclo = ['acorde', 'campana', 'moneda', 'pop'];

            foreach ($filasPreg as $fp) {
                $codPreg = (int) ($fp->{$pkPreg} ?? 0);
                if (! $codPreg) {
                    continue;
                }

                $filasOpc = DB::table('opcion_respuesta')
                    ->where('codigo_pregunta', $codPreg)
                    ->orderBy('codigo_opcion')
                    ->get();

                $letras = ['A', 'B', 'C', 'D'];
                $opcionesAssoc = [];
                $emojisAssoc = [];
                $sonidosAssoc = [];
                $correctaLetra = 'A';

                foreach ($filasOpc as $i => $fo) {
                    $letra = $letras[$i] ?? ('O' . ($i + 1));
                    $opcionesAssoc[$letra] = (string) ($fo->texto_opcion ?? '');
                    $emojisAssoc[$letra] = ['A' => '🌟', 'B' => '⚡', 'C' => '🎯', 'D' => '💎'][$letra] ?? '✨';
                    $sonidosAssoc[$letra] = $sonidosCiclo[$i % count($sonidosCiclo)];
                    if ((int) ($fo->es_correcta ?? 0) === 1) {
                        $correctaLetra = $letra;
                    }
                }

                $preguntas[] = [
                    'codigo_pregunta' => $codPreg,
                    'enunciado' => (string) ($fp->enunciado ?? ''),
                    'tipo_pregunta' => (string) ($fp->tipo_pregunta ?? 'opcion_multiple'),
                    'pista_visual' => '',
                    'retroalimentacion' => '',
                    'opciones' => $opcionesAssoc,
                    'emojis' => $emojisAssoc,
                    'sonidos' => $sonidosAssoc,
                    'correcta' => $correctaLetra,
                ];
            }
        }

        return [
            'descripcion' => (string) ($det['descripcion'] ?? ''),
            'dificultad' => (string) ($det['dificultad'] ?? 'Media'),
            'puntos_por_pregunta' => (int) ($det['puntos_por_pregunta'] ?? 10),
            'dinamica_gamificada' => (string) ($det['dinamica_gamificada'] ?? 'emociones_opuestos'),
            'sonido_error' => (string) ($det['sonido_error'] ?? 'error'),
            'titulo_lectura' => (string) ($det['titulo_lectura'] ?? ''),
            'texto_lectura' => (string) ($det['texto_lectura'] ?? ''),
            'escenas_animacion' => is_array($det['escenas_animacion'] ?? null) ? $det['escenas_animacion'] : [],
            'preguntas' => $preguntas,
            'imagen_url' => (string) ($det['imagen_url'] ?? asset('assets/img/libritoAct.png')),
        ];
    }

    private function tipoPreguntaPorActividad(): string
    {
        return match ($this->tipo_actividad) {
            'Gamificada' => 'gamificada_' . $this->dinamica_gamificada,
            'Trivia' => 'trivia',
            'Taller' => 'taller_lectura',
            default => 'opcion_multiple',
        };
    }

    private function sincronizarPreguntasEnBD(int $codigoActividad, array $preguntas): array
    {
        if (! Schema::hasTable('pregunta') || ! Schema::hasTable('opcion_respuesta')) {
            return $preguntas;
        }

        $pkPreg = Schema::hasColumn('pregunta', 'codigo_pregunta') ? 'codigo_pregunta' : 'id';
        $tieneTipoPreg = Schema::hasColumn('pregunta', 'tipo_pregunta');
        $tieneActPreg = Schema::hasColumn('pregunta', 'codigo_actividad');

        $idsExistentes = $tieneActPreg
            ? DB::table('pregunta')->where('codigo_actividad', $codigoActividad)->pluck($pkPreg)->all()
            : [];

        $idsConservados = [];
        $resultado = [];
        $tipoDefault = $this->tipoPreguntaPorActividad();

        foreach ($preguntas as $preg) {
            $enunciado = trim((string) ($preg['enunciado'] ?? ''));
            if ($enunciado === '') {
                continue;
            }

            $tipoPreg = trim((string) ($preg['tipo_pregunta'] ?? $tipoDefault)) ?: $tipoDefault;
            $opciones = is_array($preg['opciones'] ?? null) ? $preg['opciones'] : [];
            $emojis = is_array($preg['emojis'] ?? null) ? $preg['emojis'] : [];
            $sonidos = is_array($preg['sonidos'] ?? null) ? $preg['sonidos'] : [];
            $correcta = (string) ($preg['correcta'] ?? 'A');
            $codPregActual = isset($preg['codigo_pregunta']) && (int) $preg['codigo_pregunta'] > 0
                ? (int) $preg['codigo_pregunta']
                : null;

            $payloadPreg = [
                'enunciado' => $enunciado,
            ];
            if ($tieneTipoPreg) {
                $payloadPreg['tipo_pregunta'] = $tipoPreg;
            }
            if ($tieneActPreg) {
                $payloadPreg['codigo_actividad'] = $codigoActividad;
            }

            if ($codPregActual && in_array($codPregActual, $idsExistentes, true)) {
                DB::table('pregunta')->where($pkPreg, $codPregActual)->update($payloadPreg);
                DB::table('opcion_respuesta')->where('codigo_pregunta', $codPregActual)->delete();
                $codPregGuardado = $codPregActual;
            } else {
                $codPregGuardado = (int) DB::table('pregunta')->insertGetId($payloadPreg, $pkPreg);
            }

            $idsConservados[] = $codPregGuardado;

            foreach ($opciones as $letra => $textoOpc) {
                $textoLimpio = trim((string) $textoOpc);
                if ($textoLimpio === '') {
                    continue;
                }

                DB::table('opcion_respuesta')->insert([
                    'texto_opcion' => $textoLimpio,
                    'es_correcta' => ((string) $letra === $correcta) ? 1 : 0,
                    'codigo_pregunta' => $codPregGuardado,
                ]);
            }

            $resultado[] = [
                'codigo_pregunta' => $codPregGuardado,
                'enunciado' => $enunciado,
                'tipo_pregunta' => $tipoPreg,
                'pista_visual' => (string) ($preg['pista_visual'] ?? ''),
                'retroalimentacion' => (string) ($preg['retroalimentacion'] ?? ''),
                'opciones' => $opciones,
                'emojis' => $emojis,
                'sonidos' => $sonidos,
                'correcta' => $correcta,
            ];
        }

        $idsAEliminar = array_diff($idsExistentes, $idsConservados);
        if (! empty($idsAEliminar)) {
            DB::table('opcion_respuesta')->whereIn('codigo_pregunta', $idsAEliminar)->delete();
            DB::table('pregunta')->whereIn($pkPreg, $idsAEliminar)->delete();
        }

        return $resultado;
    }

    public function mount(): void
    {
        $user = auth()->user();

        if ($user && Schema::hasTable('docente')) {
            $docenteId = null;

            if (Schema::hasColumn('docente', 'id_usuario') && isset($user->id_usuario)) {
                $docenteId = DB::table('docente')
                    ->where('id_usuario', $user->id_usuario)
                    ->value('id_docente');
            } elseif (Schema::hasColumn('docente', 'id_persona') && isset($user->id_persona)) {
                $docenteId = DB::table('docente')
                    ->where('id_persona', $user->id_persona)
                    ->value('id_docente');
            }

            if ($docenteId) {
                $this->id_docente = (string) $docenteId;
            }
        }
    }

    public function guardarPreguntaEnLista(): void
    {
        $this->validate([
            'nuevaPregunta' => ['required', 'string', 'max:250'],
            'pistaVisual' => ['nullable', 'string', 'max:60'],
            'opcionA' => ['required', 'string', 'max:150'],
            'emojiA' => ['nullable', 'string', 'max:12'],
            'sonidoA' => ['required', 'in:pop,moneda,campana,acorde'],
            'opcionB' => ['required', 'string', 'max:150'],
            'emojiB' => ['nullable', 'string', 'max:12'],
            'sonidoB' => ['required', 'in:pop,moneda,campana,acorde'],
            'opcionC' => ['nullable', 'string', 'max:150'],
            'emojiC' => ['nullable', 'string', 'max:12'],
            'sonidoC' => ['required', 'in:pop,moneda,campana,acorde'],
            'opcionD' => ['nullable', 'string', 'max:150'],
            'emojiD' => ['nullable', 'string', 'max:12'],
            'sonidoD' => ['required', 'in:pop,moneda,campana,acorde'],
            'respuestaCorrecta' => ['required', 'in:A,B,C,D'],
            'retroalimentacion' => ['nullable', 'string', 'max:250'],
        ], [
            'nuevaPregunta.required' => 'Escribe el enunciado o reto.',
            'opcionA.required' => 'Escribe al menos la ficha/opción A.',
            'opcionB.required' => 'Escribe al menos la ficha/opción B.',
        ]);

        $candidatas = [
            'A' => ['texto' => trim($this->opcionA), 'emoji' => trim($this->emojiA) ?: '🌟', 'sonido' => $this->sonidoA],
            'B' => ['texto' => trim($this->opcionB), 'emoji' => trim($this->emojiB) ?: '⚡', 'sonido' => $this->sonidoB],
            'C' => ['texto' => trim($this->opcionC), 'emoji' => trim($this->emojiC) ?: '🎯', 'sonido' => $this->sonidoC],
            'D' => ['texto' => trim($this->opcionD), 'emoji' => trim($this->emojiD) ?: '💎', 'sonido' => $this->sonidoD],
        ];

        $opciones = [];
        $emojis = [];
        $sonidos = [];
        foreach ($candidatas as $letra => $info) {
            if ($info['texto'] !== '') {
                $opciones[$letra] = $info['texto'];
                $emojis[$letra] = $info['emoji'];
                $sonidos[$letra] = $info['sonido'];
            }
        }

        $correcta = array_key_exists($this->respuestaCorrecta, $opciones)
            ? $this->respuestaCorrecta
            : 'A';

        $codigoExistente = null;
        if ($this->editandoIndicePregunta !== null && isset($this->preguntas[$this->editandoIndicePregunta])) {
            $codigoExistente = $this->preguntas[$this->editandoIndicePregunta]['codigo_pregunta'] ?? null;
        }

        $item = [
            'codigo_pregunta' => $codigoExistente,
            'enunciado' => trim($this->nuevaPregunta),
            'tipo_pregunta' => $this->tipoPreguntaPorActividad(),
            'pista_visual' => trim($this->pistaVisual),
            'retroalimentacion' => trim($this->retroalimentacion),
            'opciones' => $opciones,
            'emojis' => $emojis,
            'sonidos' => $sonidos,
            'correcta' => $correcta,
        ];

        if ($this->editandoIndicePregunta !== null && isset($this->preguntas[$this->editandoIndicePregunta])) {
            $this->preguntas[$this->editandoIndicePregunta] = $item;
        } else {
            $this->preguntas[] = $item;
        }

        $this->resetCamposPregunta();
    }

    public function editarPreguntaEnLista(int $indice): void
    {
        if (! isset($this->preguntas[$indice])) {
            return;
        }

        $preg = $this->preguntas[$indice];
        $opciones = is_array($preg['opciones'] ?? null) ? $preg['opciones'] : [];
        $emojis = is_array($preg['emojis'] ?? null) ? $preg['emojis'] : [];
        $sonidos = is_array($preg['sonidos'] ?? null) ? $preg['sonidos'] : [];

        $this->editandoIndicePregunta = $indice;
        $this->nuevaPregunta = (string) ($preg['enunciado'] ?? '');
        $this->pistaVisual = (string) ($preg['pista_visual'] ?? '');
        $this->retroalimentacion = (string) ($preg['retroalimentacion'] ?? '');

        $this->opcionA = (string) ($opciones['A'] ?? '');
        $this->emojiA = (string) ($emojis['A'] ?? '😢');
        $this->sonidoA = (string) ($sonidos['A'] ?? 'acorde');

        $this->opcionB = (string) ($opciones['B'] ?? '');
        $this->emojiB = (string) ($emojis['B'] ?? '😄');
        $this->sonidoB = (string) ($sonidos['B'] ?? 'campana');

        $this->opcionC = (string) ($opciones['C'] ?? '');
        $this->emojiC = (string) ($emojis['C'] ?? '😠');
        $this->sonidoC = (string) ($sonidos['C'] ?? 'moneda');

        $this->opcionD = (string) ($opciones['D'] ?? '');
        $this->emojiD = (string) ($emojis['D'] ?? '😌');
        $this->sonidoD = (string) ($sonidos['D'] ?? 'pop');

        $this->respuestaCorrecta = (string) ($preg['correcta'] ?? 'A');
        $this->resetErrorBag(['nuevaPregunta', 'pistaVisual', 'opcionA', 'opcionB', 'opcionC', 'opcionD', 'respuestaCorrecta', 'retroalimentacion']);
    }

    public function cancelarEdicionPregunta(): void
    {
        $this->resetCamposPregunta();
    }

    public function quitarPregunta(int $indice): void
    {
        if (! isset($this->preguntas[$indice])) {
            return;
        }

        unset($this->preguntas[$indice]);
        $this->preguntas = array_values($this->preguntas);

        if ($this->editandoIndicePregunta === $indice) {
            $this->resetCamposPregunta();
        }
    }

    private function resetCamposPregunta(): void
    {
        $this->editandoIndicePregunta = null;
        $this->nuevaPregunta = '';
        $this->pistaVisual = '';
        $this->retroalimentacion = '';

        $this->opcionA = '';
        $this->emojiA = '😢';
        $this->sonidoA = 'acorde';

        $this->opcionB = '';
        $this->emojiB = '😄';
        $this->sonidoB = 'campana';

        $this->opcionC = '';
        $this->emojiC = '😠';
        $this->sonidoC = 'moneda';

        $this->opcionD = '';
        $this->emojiD = '😌';
        $this->sonidoD = 'pop';

        $this->respuestaCorrecta = 'A';
        $this->resetErrorBag(['nuevaPregunta', 'pistaVisual', 'opcionA', 'opcionB', 'opcionC', 'opcionD', 'respuestaCorrecta', 'retroalimentacion']);
    }

    public function toggleMenu(): void
    {
        $this->menuAbierto = ! $this->menuAbierto;
    }

    public function cerrarSesion(): void
    {
        Auth::guard('web')->logout();

        session()->invalidate();
        session()->regenerateToken();

        $this->redirect(route('login'), navigate: true);
    }

    public function seleccionarPreset(string $archivo): void
    {
        $this->modoImagen = 'preset';
        $this->imagenPreset = $archivo;
        $this->imagenSubida = null;
    }

    public function updatedImagenSubida(): void
    {
        $this->validate([
            'imagenSubida' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ], [
            'imagenSubida.image' => 'El archivo debe ser una imagen válida.',
            'imagenSubida.mimes' => 'Solo se permiten imágenes JPG o PNG.',
            'imagenSubida.max' => 'La imagen no puede pesar más de 5 MB.',
        ]);

        if (! $this->imagenSubida) {
            return;
        }

        $ruta = $this->imagenSubida->store('actividades', 'public');
        $this->imagenGuardadaUrl = asset('storage/' . $ruta);
        $this->modoImagen = 'subida';
    }

    private function urlImagenActualFormulario(): string
    {
        if ($this->modoImagen === 'subida' && ! empty($this->imagenGuardadaUrl)) {
            return $this->imagenGuardadaUrl;
        }

        return asset('assets/img/' . $this->imagenPreset);
    }

    public function abrirCrear(): void
    {
        $this->limpiarFormulario(mantenerDocente: true);
        $this->mostrarFormulario = true;
        $this->mensaje = '';
    }

    public function cerrarFormulario(): void
    {
        $this->limpiarFormulario(mantenerDocente: true);
        $this->mostrarFormulario = false;
    }

    public function guardar(): void
    {
        $validated = $this->validate([
            'nombre_actividad' => ['required', 'string', 'max:150'],
            'tipo_actividad' => ['required', 'in:Gamificada,Quiz,Trivia,Taller'],
            'codigo_asignatura' => ['required', 'integer', 'min:1'],
            'id_docente' => ['required', 'integer', 'min:1'],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'dificultad' => ['required', 'in:Facil,Media,Dificil'],
            'puntos_por_pregunta' => ['required', 'integer', 'min:5', 'max:500'],
            'dinamica_gamificada' => ['required', 'in:emociones_opuestos,abecedario,asociacion'],
            'sonido_error' => ['required', 'in:error,pop'],
            'titulo_lectura' => ['nullable', 'string', 'max:150'],
            'texto_lectura' => ['nullable', 'string', 'max:3000'],
            'escenas_animacion' => ['nullable', 'string', 'max:2000'],
            'imagenSubida' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ], [
            'nombre_actividad.required' => 'Escribe el nombre de la actividad.',
            'tipo_actividad.required' => 'Selecciona el tipo de actividad.',
            'codigo_asignatura.required' => 'Ingresa el código de asignatura.',
            'id_docente.required' => 'Ingresa el ID del docente.',
        ]);

        if ($this->imagenSubida) {
            $ruta = $this->imagenSubida->store('actividades', 'public');
            $this->imagenGuardadaUrl = asset('storage/' . $ruta);
            $this->modoImagen = 'subida';
        }

        $urlFinalImagen = $this->urlImagenActualFormulario();

        $datos = [
            'nombre_actividad' => trim($validated['nombre_actividad']),
            'tipo_actividad' => trim($validated['tipo_actividad']),
            'codigo_asignatura' => (int) $validated['codigo_asignatura'],
            'id_docente' => (int) $validated['id_docente'],
        ];

        $escenasLista = array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', $this->escenas_animacion) ?: []),
            fn ($linea) => $linea !== ''
        ));

        $esEdicion = (bool) $this->codigo_actividad;
        $codigoGuardado = null;

        DB::transaction(function () use ($datos, $urlFinalImagen, $escenasLista, &$codigoGuardado) {
            if ($this->codigo_actividad) {
                ActividadEvaluativa::where('codigo_actividad', $this->codigo_actividad)
                    ->update($datos);
                $codigoGuardado = (int) $this->codigo_actividad;
            } else {
                $nueva = ActividadEvaluativa::create($datos);
                $codigoGuardado = (int) $nueva->codigo_actividad;
            }

            $preguntasGuardadas = $this->sincronizarPreguntasEnBD($codigoGuardado, $this->preguntas);

            $detalles = [
                'descripcion' => trim($this->descripcion),
                'dificultad' => $this->dificultad,
                'puntos_por_pregunta' => (int) $this->puntos_por_pregunta,
                'dinamica_gamificada' => $this->dinamica_gamificada,
                'sonido_error' => $this->sonido_error,
                'titulo_lectura' => $this->tipo_actividad === 'Taller' ? trim($this->titulo_lectura) : '',
                'texto_lectura' => $this->tipo_actividad === 'Taller' ? trim($this->texto_lectura) : '',
                'escenas_animacion' => $this->tipo_actividad === 'Taller' ? $escenasLista : [],
                'preguntas' => $preguntasGuardadas,
                'imagen_url' => $urlFinalImagen,
            ];

            $this->guardarDetallesActividad($codigoGuardado, $detalles);
        });

        $this->mensaje = $esEdicion
            ? 'Actividad y contenido actualizados correctamente.'
            : 'Actividad creada y guardada correctamente.';

        $this->limpiarFormulario(mantenerDocente: true);
        $this->mostrarFormulario = false;
    }

    public function editar(int $codigo): void
    {
        $actividad = ActividadEvaluativa::findOrFail($codigo);
        $det = $this->obtenerDetallesActividad($codigo);

        $this->codigo_actividad = (int) $actividad->codigo_actividad;
        $this->nombre_actividad = (string) $actividad->nombre_actividad;
        $this->tipo_actividad = in_array($actividad->tipo_actividad, ['Gamificada', 'Quiz', 'Trivia', 'Taller'], true)
            ? (string) $actividad->tipo_actividad
            : 'Gamificada';
        $this->codigo_asignatura = (string) $actividad->codigo_asignatura;
        $this->id_docente = (string) $actividad->id_docente;

        $this->descripcion = $det['descripcion'];
        $this->dificultad = in_array($det['dificultad'], ['Facil', 'Media', 'Dificil'], true) ? $det['dificultad'] : 'Media';
        $this->puntos_por_pregunta = $det['puntos_por_pregunta'];
        $this->dinamica_gamificada = in_array($det['dinamica_gamificada'], ['emociones_opuestos', 'abecedario', 'asociacion'], true)
            ? $det['dinamica_gamificada']
            : 'emociones_opuestos';
        $this->sonido_error = in_array($det['sonido_error'], ['error', 'pop'], true)
            ? $det['sonido_error']
            : 'error';
        $this->titulo_lectura = $det['titulo_lectura'];
        $this->texto_lectura = $det['texto_lectura'];
        $this->escenas_animacion = implode("\n", $det['escenas_animacion']);
        $this->preguntas = $det['preguntas'];
        $this->resetCamposPregunta();

        $imgActual = $det['imagen_url'];
        $presetCoincide = collect($this->ilustracionesDisponibles())
            ->first(fn ($op) => str_ends_with($imgActual, '/' . $op['archivo']));

        if ($presetCoincide) {
            $this->modoImagen = 'preset';
            $this->imagenPreset = $presetCoincide['archivo'];
            $this->imagenGuardadaUrl = null;
        } else {
            $this->modoImagen = 'subida';
            $this->imagenGuardadaUrl = $imgActual;
        }

        $this->imagenSubida = null;
        $this->resetErrorBag();
        $this->mensaje = '';
        $this->mostrarFormulario = true;
    }

    public function eliminar(int $codigo): void
    {
        DB::transaction(function () use ($codigo) {
            if (Schema::hasTable('pregunta') && Schema::hasTable('opcion_respuesta')) {
                $pkPreg = Schema::hasColumn('pregunta', 'codigo_pregunta') ? 'codigo_pregunta' : 'id';
                $idsPreg = DB::table('pregunta')->where('codigo_actividad', $codigo)->pluck($pkPreg)->all();
                if (! empty($idsPreg)) {
                    DB::table('opcion_respuesta')->whereIn('codigo_pregunta', $idsPreg)->delete();
                    DB::table('pregunta')->whereIn($pkPreg, $idsPreg)->delete();
                }
            }

            ActividadEvaluativa::where('codigo_actividad', $codigo)->delete();

            $mapa = $this->mapaDetalles();
            if (isset($mapa[$codigo])) {
                unset($mapa[$codigo]);
                Cache::forever('edugames_act_detalles', $mapa);
            }
        });

        if ($this->codigo_actividad === $codigo) {
            $this->limpiarFormulario(mantenerDocente: true);
            $this->mostrarFormulario = false;
        }

        $this->mensaje = 'Actividad eliminada.';
    }

    public function limpiarFormulario(bool $mantenerDocente = false): void
    {
        $docenteActual = $mantenerDocente ? $this->id_docente : '';

        $this->codigo_actividad = null;
        $this->nombre_actividad = '';
        $this->tipo_actividad = 'Gamificada';
        $this->codigo_asignatura = '';
        $this->id_docente = $docenteActual;
        $this->descripcion = '';
        $this->dificultad = 'Media';
        $this->puntos_por_pregunta = 10;
        $this->dinamica_gamificada = 'emociones_opuestos';
        $this->sonido_error = 'error';
        $this->titulo_lectura = '';
        $this->texto_lectura = '';
        $this->escenas_animacion = '';
        $this->resetCamposPregunta();
        $this->preguntas = [];
        $this->modoImagen = 'preset';
        $this->imagenPreset = 'libritoAct.png';
        $this->imagenSubida = null;
        $this->imagenGuardadaUrl = null;
        $this->resetErrorBag();
    }

    public function with(): array
    {
        $query = ActividadEvaluativa::query()
            ->orderByDesc('codigo_actividad');

        if (trim($this->buscar) !== '') {
            $termino = '%' . trim($this->buscar) . '%';
            $query->where(function ($q) use ($termino) {
                $q->where('nombre_actividad', 'like', $termino)
                    ->orWhere('tipo_actividad', 'like', $termino)
                    ->orWhere('codigo_asignatura', 'like', $termino)
                    ->orWhere('id_docente', 'like', $termino);
            });
        }

        if ($this->filtroTipo !== '') {
            $query->where('tipo_actividad', $this->filtroTipo);
        }

        $asignaturas = Schema::hasTable('asignatura')
            ? DB::table('asignatura')->get()
            : collect();

        $actividades = $query->get()->map(function ($act) {
            $det = $this->obtenerDetallesActividad((int) $act->codigo_actividad);
            $act->imagen_url = $det['imagen_url'];
            $act->total_preguntas = count($det['preguntas']);
            $act->dificultad_label = $det['dificultad'];
            $act->puntos_totales = $act->total_preguntas * $det['puntos_por_pregunta'];

            return $act;
        });

        return [
            'usuario' => auth()->user(),
            'actividades' => $actividades,
            'asignaturas' => $asignaturas,
            'ilustraciones' => $this->ilustracionesDisponibles(),
            'sonidosFicha' => $this->opcionesSonidoFicha(),
            'previewImagenUrl' => $this->urlImagenActualFormulario(),
        ];
    }
}; ?>

<div class="act-page" @click.outside="$wire.set('menuAbierto', false)">
    @vite(['resources/css/actividades-docente.css'])

    <style>
        @keyframes duoFloat {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-6px) rotate(1.5deg); }
        }
        @keyframes duoJump {
            0% { transform: translateY(0) scale(1); }
            35% { transform: translateY(-12px) scale(1.1); }
            70% { transform: translateY(0) scale(0.96); }
            100% { transform: translateY(0) scale(1); }
        }
        @keyframes duoWiggle {
            0%, 100% { transform: rotate(0deg); }
            25% { transform: rotate(-5deg); }
            75% { transform: rotate(5deg); }
        }
        @keyframes bookOpenPulse {
            0%, 100% { transform: scale(1) rotate(-2deg); }
            50% { transform: scale(1.08) rotate(2deg); }
        }
        .game-btn-3d {
            transition: transform 0.1s ease, box-shadow 0.1s ease, filter 0.15s ease;
        }
        .game-btn-3d:hover {
            filter: brightness(1.03);
            transform: translateY(-2px);
        }
        .game-btn-3d:active {
            transform: translateY(3px) !important;
            box-shadow: 0 1px 0 rgba(0,0,0,0.18) !important;
        }
        .duo-mascot-idle {
            animation: duoFloat 2.6s ease-in-out infinite;
        }
        .duo-mascot-happy {
            animation: duoJump 0.45s ease;
        }
        .duo-mascot-sad {
            animation: duoWiggle 0.35s ease;
        }
        .book-anim-active {
            animation: bookOpenPulse 1.4s ease-in-out infinite;
        }
        .studio-board {
            background:
                radial-gradient(circle at 12% 10%, rgba(124, 58, 237, 0.12), transparent 36%),
                radial-gradient(circle at 88% 15%, rgba(16, 185, 129, 0.14), transparent 38%),
                linear-gradient(180deg, #F5F3FF 0%, #EEF2FF 55%, #ECFDF5 100%);
            border: 2.5px solid #C4B5FD;
            border-radius: 28px;
            padding: 1.35rem;
            box-shadow: 0 18px 36px rgba(79, 70, 229, 0.12);
        }
    </style>

    <script>
        window.eduStudioSound = function (tipo) {
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                const ctx = new AudioCtx();
                const ahora = ctx.currentTime;

                const tocarNota = (freq, inicio, duracion, onda = 'sine', ganancia = 0.13) => {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = onda;
                    osc.frequency.setValueAtTime(freq, inicio);
                    gain.gain.setValueAtTime(ganancia, inicio);
                    gain.gain.exponentialRampToValueAtTime(0.001, inicio + duracion);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start(inicio);
                    osc.stop(inicio + duracion);
                };

                if (tipo === 'campana') {
                    tocarNota(784, ahora, 0.12, 'triangle', 0.15);
                    tocarNota(1046.5, ahora + 0.11, 0.24, 'triangle', 0.15);
                } else if (tipo === 'moneda') {
                    tocarNota(987.77, ahora, 0.08, 'sine', 0.14);
                    tocarNota(1318.51, ahora + 0.07, 0.22, 'sine', 0.14);
                } else if (tipo === 'pop') {
                    tocarNota(390, ahora, 0.07, 'sine', 0.15);
                    tocarNota(560, ahora + 0.05, 0.08, 'sine', 0.13);
                } else if (tipo === 'error') {
                    tocarNota(240, ahora, 0.14, 'sawtooth', 0.08);
                    tocarNota(180, ahora + 0.12, 0.18, 'sawtooth', 0.08);
                } else {
                    tocarNota(523.25, ahora, 0.1, 'triangle', 0.15);
                    tocarNota(659.25, ahora + 0.09, 0.1, 'triangle', 0.15);
                    tocarNota(783.99, ahora + 0.18, 0.22, 'triangle', 0.16);
                }
            } catch (e) {}
        };
    </script>

    <header class="act-navbar">
        <a href="{{ route('docente.dashboard') }}" wire:navigate class="act-brand">
            <img src="{{ asset('assets/img/EduGames Kids.png') }}" alt="EduGames Kids">
        </a>

        <nav class="act-nav-links">
            <a href="{{ route('docente.dashboard') }}" wire:navigate class="act-nav-link">
                <img src="{{ asset('assets/img/CasaDash.png') }}" alt="Inicio" class="act-nav-icon">
                <span>Inicio</span>
            </a>
            <a href="{{ route('docente.actividades.index') }}" wire:navigate class="act-nav-link active">
                <img src="{{ asset('assets/img/ActividadesDash.png') }}" alt="Actividades" class="act-nav-icon">
                <span>Actividades</span>
            </a>
            <a href="{{ route('docente.estudiantes.index') }}" wire:navigate class="act-nav-link">
                <img src="{{ asset('assets/img/EstudiantesDash.png') }}" alt="Mis estudiantes" class="act-nav-icon">
                <span>Mis estudiantes</span>
            </a>
        </nav>

        <div class="act-profile-menu">
            <button type="button" wire:click="toggleMenu" class="act-user-chip" style="display: inline-flex; align-items: center; gap: 0.55rem;">
                <img
                    src="{{ edugames_avatar_url($usuario) }}"
                    alt="Avatar de {{ $usuario?->nombre_usuario ?? 'Profe' }}"
                    style="width: 30px; height: 30px; border-radius: 50%; object-fit: cover; background: #FFFFFF; border: 1.5px solid #10B981; flex-shrink: 0;"
                >
                <span>Docente: {{ $usuario?->nombre_usuario ?? 'Profe' }}</span>
                <span>▾</span>
            </button>

            @if ($menuAbierto)
                <div class="act-dropdown">
                    <a href="{{ route('settings.profile') }}" wire:navigate class="act-dropdown-item">
                        Configurar perfil
                    </a>
                    <button type="button" wire:click="cerrarSesion" class="act-dropdown-item danger">
                        Cerrar sesión
                    </button>
                </div>
            @endif
        </div>
    </header>

    <main class="act-container">
        <section class="act-banner">
            <div>
                <span class="act-banner-pill">✨ ¡Aprender puede ser una aventura!</span>
                <h1>Actividades evaluativas</h1>
                <p>Crea o actualiza niveles interactivos con sonido distinto por ficha, escenas de cuento y prueba en vivo.</p>
            </div>

            <button type="button" wire:click="abrirCrear" class="btn-act-toggle game-btn-3d" style="box-shadow: 0 4px 0 rgba(15, 23, 42, 0.2);">
                + Nueva actividad
            </button>
        </section>

        @if ($mensaje)
            <div class="act-alert">
                {{ $mensaje }}
            </div>
        @endif

        @if ($mostrarFormulario)
            <section
                class="studio-board"
                x-data="{
                    estadoPrueba: null,
                    mensajePrueba: '',
                    rachaPrueba: 0,
                    puntosPrueba: 0,
                    reaccionMascota: 'idle',
                    libroAbierto: false,
                    escenaActual: 0,
                    animandoEscena: false,
                    reproducirEscenas() {
                        const lineas = ($wire.escenas_animacion || '').split(/\r?\n/).map(s => s.trim()).filter(Boolean);
                        if (!lineas.length) return;
                        this.libroAbierto = true;
                        this.escenaActual = 0;
                        this.animandoEscena = true;
                        window.eduStudioSound('campana');
                        setTimeout(() => { this.animandoEscena = false; }, 450);

                        let i = 0;
                        if (this._timerEscena) clearInterval(this._timerEscena);
                        this._timerEscena = setInterval(() => {
                            i++;
                            if (i >= lineas.length) {
                                clearInterval(this._timerEscena);
                                return;
                            }
                            this.escenaActual = i;
                            this.animandoEscena = true;
                            window.eduStudioSound('pop');
                            setTimeout(() => { this.animandoEscena = false; }, 450);
                        }, 1800);
                    },
                    probarTarjeta(letra, texto, sonidoFicha, retro) {
                        const esCorrecta = (letra === $wire.respuestaCorrecta);
                        if (esCorrecta) {
                            window.eduStudioSound(sonidoFicha || 'acorde');
                            this.estadoPrueba = 'ok';
                            this.reaccionMascota = 'happy';
                            this.rachaPrueba++;
                            this.puntosPrueba += Number($wire.puntos_por_pregunta || 10);
                            this.mensajePrueba = retro || ('¡Excelente! ' + (texto || ('Ficha ' + letra)) + ' +' + ($wire.puntos_por_pregunta || 10) + ' XP');
                        } else {
                            window.eduStudioSound($wire.sonido_error || 'error');
                            this.estadoPrueba = 'fail';
                            this.reaccionMascota = 'sad';
                            this.rachaPrueba = 0;
                            this.mensajePrueba = '¡Ups! ' + (texto || ('Ficha ' + letra)) + ' no es la ganadora. ¡Intenta otra!';
                        }
                        setTimeout(() => { this.reaccionMascota = 'idle'; }, 500);
                    }
                }"
            >
                <!-- BARRA SUPERIOR DEL ESTUDIO CON PRESETS RÁPIDOS -->
                <div style="display:flex;align-items:center;justify-content:space-between;gap:0.75rem;flex-wrap:wrap;margin-bottom:1.15rem;background:linear-gradient(90deg,#4F46E5 0%,#7C3AED 55%,#0EA5E9 100%);padding:0.9rem 1.2rem;border-radius:20px;color:#FFFFFF;box-shadow:0 6px 0 #3730A3;">
                    <div style="display:flex;align-items:center;gap:0.75rem;">
                        <img
                            src="{{ asset('assets/img/edm.png') }}"
                            alt="Mascota EDU"
                            class="duo-mascot-idle"
                            style="width:46px;height:46px;object-fit:contain;background:#FFFFFF;border-radius:14px;padding:4px;"
                        >
                        <div>
                            <div style="font-weight:900;font-size:1.05rem;">
                                {{ $codigo_actividad ? '🎮 Editando Nivel #' . $codigo_actividad : '🎮 Estudio de Creación Interactiva' }}
                            </div>
                            <div style="font-size:0.8rem;opacity:0.92;font-weight:600;">
                                Asigna un sonido distinto a cada ficha o prueba las escenas del cuento
                            </div>
                        </div>
                    </div>

                    <div style="display:flex;align-items:center;gap:0.45rem;flex-wrap:wrap;">
                        <button
                            type="button"
                            wire:click="cargarPlantillaEjemplo('emociones')"
                            class="game-btn-3d"
                            style="background:#FBBF24;color:#1E293B;border:none;border-bottom:3px solid #D97706;border-radius:12px;padding:0.42rem 0.78rem;font-size:0.78rem;font-weight:900;cursor:pointer;"
                        >
                            😊 Ejemplo Emociones
                        </button>
                        <button
                            type="button"
                            wire:click="cargarPlantillaEjemplo('abecedario')"
                            class="game-btn-3d"
                            style="background:#34D399;color:#064E3B;border:none;border-bottom:3px solid #059669;border-radius:12px;padding:0.42rem 0.78rem;font-size:0.78rem;font-weight:900;cursor:pointer;"
                        >
                            🔤 Ejemplo Abecedario
                        </button>
                        <button
                            type="button"
                            wire:click="cargarPlantillaEjemplo('cuento')"
                            class="game-btn-3d"
                            style="background:#F472B6;color:#FFFFFF;border:none;border-bottom:3px solid #DB2777;border-radius:12px;padding:0.42rem 0.78rem;font-size:0.78rem;font-weight:900;cursor:pointer;"
                        >
                            📖 Ejemplo Caperucita Roja
                        </button>
                    </div>
                </div>

                <div class="act-editor-grid" style="gap:1.25rem;">
                    <!-- PANEL IZQUIERDO: CONSTRUCTOR DE NIVEL -->
                    <div class="act-card" style="border:2px solid #DDD6FE;border-radius:22px;box-shadow:0 8px 0 #DDD6FE;">
                        <form wire:submit="guardar">
                            <div class="act-field">
                                <label for="nombre_actividad">Nombre de la actividad</label>
                                <input
                                    id="nombre_actividad"
                                    type="text"
                                    wire:model.live="nombre_actividad"
                                    placeholder="Ej. Palabras Mágicas o Caperucita Roja"
                                    class="act-input"
                                >
                                @error('nombre_actividad') <span class="act-error">{{ $message }}</span> @enderror
                            </div>

                            <div class="act-field">
                                <label for="descripcion_act">Misión / consigna para el jugador</label>
                                <textarea
                                    id="descripcion_act"
                                    rows="2"
                                    wire:model.live="descripcion"
                                    placeholder="Ej. Presta atención y toca la ficha correcta."
                                    class="act-input"
                                    style="resize:vertical;"
                                ></textarea>
                                @error('descripcion') <span class="act-error">{{ $message }}</span> @enderror
                            </div>

                            <div class="act-row-2">
                                <div class="act-field">
                                    <label for="codigo_asignatura">Asignatura</label>
                                    @if ($asignaturas->isNotEmpty())
                                        <select id="codigo_asignatura" wire:model.live="codigo_asignatura" class="act-input">
                                            <option value="">Selecciona...</option>
                                            @foreach ($asignaturas as $asig)
                                                <option value="{{ $asig->codigo_asignatura ?? $asig->id }}">
                                                    {{ $asig->codigo_asignatura ?? $asig->id }} - {{ $asig->nombre_asignatura ?? $asig->nombre ?? 'Asignatura' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    @else
                                        <input
                                            id="codigo_asignatura"
                                            type="number"
                                            min="1"
                                            wire:model.live="codigo_asignatura"
                                            placeholder="Ej. 1"
                                            class="act-input"
                                        >
                                    @endif
                                    @error('codigo_asignatura') <span class="act-error">{{ $message }}</span> @enderror
                                </div>

                                <div class="act-field">
                                    <label for="id_docente">ID Docente</label>
                                    <input
                                        id="id_docente"
                                        type="number"
                                        min="1"
                                        wire:model.live="id_docente"
                                        placeholder="Ej. 1"
                                        class="act-input"
                                    >
                                    @error('id_docente') <span class="act-error">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            @if ($tipo_actividad === 'Taller')
                                <div style="margin-top:0.85rem;padding:0.95rem;border:2px solid #A78BFA;border-radius:18px;background:linear-gradient(135deg,#F5F3FF 0%,#EDE9FE 100%);">
                                    <div style="font-weight:900;color:#4C1D95;margin-bottom:0.5rem;">
                                        📖 Cuento y escenas animadas (Taller)
                                    </div>
                                    <div class="act-field">
                                        <label for="titulo_lectura">Título del cuento</label>
                                        <input id="titulo_lectura" type="text" wire:model.live="titulo_lectura" placeholder="Ej. Caperucita Roja" class="act-input">
                                    </div>
                                    <div class="act-field">
                                        <label for="texto_lectura">Historia / aviso inicial</label>
                                        <textarea id="texto_lectura" rows="2" wire:model.live="texto_lectura" placeholder="Escribe aquí la historia..." class="act-input" style="resize:vertical;"></textarea>
                                    </div>
                                    <div class="act-field" style="margin-bottom:0;">
                                        <label for="escenas_animacion">Escenas del cuento (1 escena por línea)</label>
                                        <textarea id="escenas_animacion" rows="3" wire:model.live="escenas_animacion" placeholder="Escena 1...&#10;Escena 2..." class="act-input" style="resize:vertical;"></textarea>
                                    </div>
                                </div>
                            @endif

                            <div class="act-field" style="margin-top: 0.8rem;">
                                <label>Portada / ilustración</label>
                                <div style="display:flex;align-items:center;gap:0.45rem;flex-wrap:wrap;margin-top:0.35rem;">
                                    @foreach ($ilustraciones as $il)
                                        @php $seleccionada = $modoImagen === 'preset' && $imagenPreset === $il['archivo']; @endphp
                                        <button
                                            type="button"
                                            wire:click="seleccionarPreset('{{ $il['archivo'] }}')"
                                            class="game-btn-3d"
                                            style="display:inline-flex;align-items:center;gap:0.4rem;padding:0.42rem 0.72rem;border-radius:14px;cursor:pointer;font-weight:800;font-size:0.84rem;border:2px solid {{ $seleccionada ? '#2563EB' : '#CBD5E1' }};border-bottom:4px solid {{ $seleccionada ? '#1D4ED8' : '#94A3B8' }};background:{{ $seleccionada ? '#EFF6FF' : '#FFFFFF' }};color:#0F172A;"
                                        >
                                            <img src="{{ asset('assets/img/' . $il['archivo']) }}" alt="{{ $il['nombre'] }}" style="width:24px;height:24px;object-fit:contain;">
                                            <span>{{ $il['nombre'] }}</span>
                                        </button>
                                    @endforeach

                                    <label class="game-btn-3d" style="display:inline-flex;align-items:center;gap:0.4rem;padding:0.42rem 0.78rem;border-radius:14px;cursor:pointer;font-weight:800;font-size:0.84rem;border:2px solid #10B981;border-bottom:4px solid #059669;background:#ECFDF5;color:#065F46;">
                                        <span>↑ Subir foto</span>
                                        <input
                                            type="file"
                                            wire:model="imagenSubida"
                                            accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                                            style="display:none;"
                                        >
                                    </label>
                                </div>
                                @error('imagenSubida') <span class="act-error">{{ $message }}</span> @enderror
                            </div>

                            <!-- FICHAS CON SONIDO INDIVIDUAL -->
                            <div style="margin-top:1rem;padding:1rem;border:2px solid #C7D2FE;border-radius:18px;background:#F8FAFF;">
                                <div style="font-weight:900;color:#1E1B4B;margin-bottom:0.65rem;">
                                    🎵 {{ $editandoIndicePregunta !== null ? 'Editando ficha #' . ($editandoIndicePregunta + 1) : 'Fichas con sonido propio' }} ({{ count($preguntas) }})
                                </div>

                                <div class="act-row-2">
                                    <div class="act-field">
                                        <label for="nuevaPregunta">Pregunta o reto</label>
                                        <input
                                            id="nuevaPregunta"
                                            type="text"
                                            wire:model.live="nuevaPregunta"
                                            placeholder="Ej. ¿Qué es lo contrario a felicidad?"
                                            class="act-input"
                                        >
                                        @error('nuevaPregunta') <span class="act-error">{{ $message }}</span> @enderror
                                    </div>

                                    <div class="act-field">
                                        <label for="pistaVisual">Letra / etiqueta / pista</label>
                                        <input
                                            id="pistaVisual"
                                            type="text"
                                            wire:model.live="pistaVisual"
                                            placeholder="Ej. Letra A o Cuento"
                                            class="act-input"
                                        >
                                    </div>
                                </div>

                                <!-- FICHA A -->
                                <div class="act-row-2">
                                    <div class="act-field">
                                        <label for="opcionA">Ficha A (emoji + texto)</label>
                                        <div style="display:flex;gap:0.35rem;">
                                            <input type="text" wire:model.live="emojiA" maxlength="10" aria-label="Emoji A" class="act-input" style="max-width:54px;text-align:center;font-size:1.1rem;padding-left:0.25rem;padding-right:0.25rem;">
                                            <input id="opcionA" type="text" wire:model.live="opcionA" placeholder="Ej. Tristeza" class="act-input">
                                        </div>
                                        <div style="display:flex;gap:0.35rem;margin-top:0.3rem;align-items:center;">
                                            <select wire:model.live="sonidoA" aria-label="Sonido Ficha A" class="act-input" style="padding:0.32rem 0.5rem;font-size:0.78rem;">
                                                @foreach ($sonidosFicha as $kSon => $lblSon)
                                                    <option value="{{ $kSon }}">{{ $lblSon }}</option>
                                                @endforeach
                                            </select>
                                            <button type="button" x-on:click="window.eduStudioSound($wire.sonidoA)" class="game-btn-3d" style="background:#EEF2FF;color:#3730A3;border:1px solid #C7D2FE;border-radius:8px;padding:0.3rem 0.5rem;font-size:0.75rem;font-weight:800;cursor:pointer;white-space:nowrap;">▶ Oír</button>
                                        </div>
                                        @error('opcionA') <span class="act-error">{{ $message }}</span> @enderror
                                    </div>

                                    <!-- FICHA B -->
                                    <div class="act-field">
                                        <label for="opcionB">Ficha B (emoji + texto)</label>
                                        <div style="display:flex;gap:0.35rem;">
                                            <input type="text" wire:model.live="emojiB" maxlength="10" aria-label="Emoji B" class="act-input" style="max-width:54px;text-align:center;font-size:1.1rem;padding-left:0.25rem;padding-right:0.25rem;">
                                            <input id="opcionB" type="text" wire:model.live="opcionB" placeholder="Ej. Alegría" class="act-input">
                                        </div>
                                        <div style="display:flex;gap:0.35rem;margin-top:0.3rem;align-items:center;">
                                            <select wire:model.live="sonidoB" aria-label="Sonido Ficha B" class="act-input" style="padding:0.32rem 0.5rem;font-size:0.78rem;">
                                                @foreach ($sonidosFicha as $kSon => $lblSon)
                                                    <option value="{{ $kSon }}">{{ $lblSon }}</option>
                                                @endforeach
                                            </select>
                                            <button type="button" x-on:click="window.eduStudioSound($wire.sonidoB)" class="game-btn-3d" style="background:#EEF2FF;color:#3730A3;border:1px solid #C7D2FE;border-radius:8px;padding:0.3rem 0.5rem;font-size:0.75rem;font-weight:800;cursor:pointer;white-space:nowrap;">▶ Oír</button>
                                        </div>
                                        @error('opcionB') <span class="act-error">{{ $message }}</span> @enderror
                                    </div>
                                </div>

                                <!-- FICHA C Y D -->
                                <div class="act-row-2">
                                    <div class="act-field">
                                        <label for="opcionC">Ficha C (opcional)</label>
                                        <div style="display:flex;gap:0.35rem;">
                                            <input type="text" wire:model.live="emojiC" maxlength="10" aria-label="Emoji C" class="act-input" style="max-width:54px;text-align:center;font-size:1.1rem;padding-left:0.25rem;padding-right:0.25rem;">
                                            <input id="opcionC" type="text" wire:model.live="opcionC" placeholder="Ej. Enojo" class="act-input">
                                        </div>
                                        <div style="display:flex;gap:0.35rem;margin-top:0.3rem;align-items:center;">
                                            <select wire:model.live="sonidoC" aria-label="Sonido Ficha C" class="act-input" style="padding:0.32rem 0.5rem;font-size:0.78rem;">
                                                @foreach ($sonidosFicha as $kSon => $lblSon)
                                                    <option value="{{ $kSon }}">{{ $lblSon }}</option>
                                                @endforeach
                                            </select>
                                            <button type="button" x-on:click="window.eduStudioSound($wire.sonidoC)" class="game-btn-3d" style="background:#EEF2FF;color:#3730A3;border:1px solid #C7D2FE;border-radius:8px;padding:0.3rem 0.5rem;font-size:0.75rem;font-weight:800;cursor:pointer;white-space:nowrap;">▶ Oír</button>
                                        </div>
                                    </div>

                                    <div class="act-field">
                                        <label for="opcionD">Ficha D (opcional)</label>
                                        <div style="display:flex;gap:0.35rem;">
                                            <input type="text" wire:model.live="emojiD" maxlength="10" aria-label="Emoji D" class="act-input" style="max-width:54px;text-align:center;font-size:1.1rem;padding-left:0.25rem;padding-right:0.25rem;">
                                            <input id="opcionD" type="text" wire:model.live="opcionD" placeholder="Ej. Calma" class="act-input">
                                        </div>
                                        <div style="display:flex;gap:0.35rem;margin-top:0.3rem;align-items:center;">
                                            <select wire:model.live="sonidoD" aria-label="Sonido Ficha D" class="act-input" style="padding:0.32rem 0.5rem;font-size:0.78rem;">
                                                @foreach ($sonidosFicha as $kSon => $lblSon)
                                                    <option value="{{ $kSon }}">{{ $lblSon }}</option>
                                                @endforeach
                                            </select>
                                            <button type="button" x-on:click="window.eduStudioSound($wire.sonidoD)" class="game-btn-3d" style="background:#EEF2FF;color:#3730A3;border:1px solid #C7D2FE;border-radius:8px;padding:0.3rem 0.5rem;font-size:0.75rem;font-weight:800;cursor:pointer;white-space:nowrap;">▶ Oír</button>
                                        </div>
                                    </div>
                                </div>

                                <div class="act-field">
                                    <label for="retroalimentacion">Celebración al acertar</label>
                                    <input
                                        id="retroalimentacion"
                                        type="text"
                                        wire:model.live="retroalimentacion"
                                        placeholder="Ej. ¡Súper! Tristeza es lo opuesto a felicidad."
                                        class="act-input"
                                    >
                                </div>

                                <div style="display:flex;align-items:flex-end;gap:0.65rem;flex-wrap:wrap;margin-top:0.45rem;">
                                    <div class="act-field" style="margin:0;min-width:155px;">
                                        <label for="respuestaCorrecta">Ficha correcta</label>
                                        <select id="respuestaCorrecta" wire:model.live="respuestaCorrecta" class="act-input">
                                            <option value="A">Ficha A</option>
                                            <option value="B">Ficha B</option>
                                            <option value="C">Ficha C</option>
                                            <option value="D">Ficha D</option>
                                        </select>
                                    </div>

                                    <button
                                        type="button"
                                        wire:click="guardarPreguntaEnLista"
                                        class="game-btn-3d"
                                        style="background:#10B981;color:#FFFFFF;border:none;border-bottom:4px solid #047857;border-radius:14px;padding:0.58rem 1rem;font-size:0.86rem;font-weight:900;cursor:pointer;"
                                    >
                                        {{ $editandoIndicePregunta !== null ? 'Guardar cambios ficha' : '+ Añadir ficha al juego' }}
                                    </button>

                                    @if ($editandoIndicePregunta !== null)
                                        <button
                                            type="button"
                                            wire:click="cancelarEdicionPregunta"
                                            class="btn-act-cancel"
                                            style="padding:0.58rem 0.85rem;font-size:0.86rem;"
                                        >
                                            Cancelar
                                        </button>
                                    @endif
                                </div>

                                @if (! empty($preguntas))
                                    <div style="margin-top:0.9rem;display:flex;flex-direction:column;gap:0.5rem;">
                                        @foreach ($preguntas as $idx => $preg)
                                            <div style="background:#FFFFFF;border:2px solid #E2E8F0;border-radius:14px;padding:0.65rem 0.85rem;display:flex;align-items:center;justify-content:space-between;gap:0.6rem;flex-wrap:wrap;">
                                                <div style="font-size:0.85rem;">
                                                    <div>
                                                        <strong>Ficha #{{ $idx + 1 }}:</strong> {{ $preg['enunciado'] }}
                                                        @if (! empty($preg['pista_visual']))
                                                            <span style="background:#FEF3C7;color:#92400E;padding:0.12rem 0.5rem;border-radius:999px;font-size:0.75rem;font-weight:800;">{{ $preg['pista_visual'] }}</span>
                                                        @endif
                                                        <span style="color:#059669;font-weight:900;">(Ganadora: {{ $preg['correcta'] }})</span>
                                                    </div>
                                                    <div style="font-size:0.78rem;color:#475569;margin-top:0.2rem;">
                                                        @foreach (($preg['opciones'] ?? []) as $k => $v)
                                                            <span>{{ ($preg['emojis'][$k] ?? '✨') }} {{ $k }}: {{ $v }} [{{ $preg['sonidos'][$k] ?? 'acorde' }}] · </span>
                                                        @endforeach
                                                    </div>
                                                </div>
                                                <div style="display:flex;gap:0.35rem;">
                                                    <button
                                                        type="button"
                                                        wire:click="editarPreguntaEnLista({{ $idx }})"
                                                        class="game-btn-3d"
                                                        style="background:#EFF6FF;color:#1D4ED8;border:1.5px solid #93C5FD;border-bottom:3px solid #3B82F6;border-radius:10px;padding:0.25rem 0.65rem;font-size:0.78rem;font-weight:800;cursor:pointer;"
                                                    >
                                                        Editar
                                                    </button>
                                                    <button
                                                        type="button"
                                                        wire:click="quitarPregunta({{ $idx }})"
                                                        class="game-btn-3d"
                                                        style="background:#FEE2E2;color:#B91C1C;border:1.5px solid #FCA5A5;border-bottom:3px solid #EF4444;border-radius:10px;padding:0.25rem 0.65rem;font-size:0.78rem;font-weight:800;cursor:pointer;"
                                                    >
                                                        Quitar
                                                    </button>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            <div class="act-actions-form" style="margin-top:1rem;">
                                <button
                                    type="submit"
                                    class="game-btn-3d"
                                    style="background:#2563EB;color:#FFFFFF;border:none;border-bottom:4px solid #1D4ED8;border-radius:14px;padding:0.68rem 1.2rem;font-weight:900;font-size:0.9rem;cursor:pointer;"
                                >
                                    {{ $codigo_actividad ? 'Actualizar actividad' : 'Guardar actividad' }}
                                </button>
                                <button
                                    type="button"
                                    wire:click="cerrarFormulario"
                                    class="game-btn-3d"
                                    style="background:#F1F5F9;color:#334155;border:1.5px solid #CBD5E1;border-bottom:4px solid #94A3B8;border-radius:14px;padding:0.68rem 1rem;font-weight:800;font-size:0.88rem;cursor:pointer;"
                                >
                                    Ocultar estudio
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- PANEL DERECHO: AJUSTES + GAME STAGE -->
                    <div class="act-preview-stack">
                        <div class="act-card" style="border:2px solid #FDE68A;border-radius:22px;box-shadow:0 8px 0 #FDE68A;">
                            <h2>Ajustes de juego</h2>
                            <div class="act-field">
                                <label for="tipo_actividad">Modo de actividad</label>
                                <select id="tipo_actividad" wire:model.live="tipo_actividad" class="act-input">
                                    <option value="Gamificada">Gamificada (fichas 3D y sonidos)</option>
                                    <option value="Quiz">Quiz (retos dinámicos)</option>
                                    <option value="Trivia">Trivia (racha y puntos)</option>
                                    <option value="Taller">Taller (libro y escenas + reto)</option>
                                </select>
                            </div>

                            @if ($tipo_actividad === 'Gamificada')
                                <div class="act-field" style="margin-top:0.5rem;">
                                    <label for="dinamica_gamificada">Dinámica gamificada</label>
                                    <select id="dinamica_gamificada" wire:model.live="dinamica_gamificada" class="act-input">
                                        <option value="emociones_opuestos">Palabras mágicas · Emociones y opuestos</option>
                                        <option value="abecedario">Abecedario · A avión, B barco...</option>
                                        <option value="asociacion">Asociación visual de fichas</option>
                                    </select>
                                </div>
                            @endif

                            <div class="act-row-2" style="margin-top:0.5rem;">
                                <div class="act-field">
                                    <label for="sonido_error">Sonido al fallar</label>
                                    <select id="sonido_error" wire:model.live="sonido_error" class="act-input">
                                        <option value="error">Suave reintento</option>
                                        <option value="pop">Pop suave</option>
                                    </select>
                                </div>

                                <div class="act-field">
                                    <label for="dificultad_act">Dificultad</label>
                                    <select id="dificultad_act" wire:model.live="dificultad" class="act-input">
                                        <option value="Facil">Fácil</option>
                                        <option value="Media">Media</option>
                                        <option value="Dificil">Difícil</option>
                                    </select>
                                </div>
                            </div>

                            <div class="act-field" style="margin-top:0.5rem;">
                                <label for="puntos_preg">XP por ficha correcta</label>
                                <input
                                    id="puntos_preg"
                                    type="number"
                                    min="5"
                                    max="500"
                                    step="5"
                                    wire:model.live="puntos_por_pregunta"
                                    class="act-input"
                                >
                            </div>
                        </div>

                        <!-- ESCENARIO DE JUEGO INTERACTIVO -->
                        <div style="background:linear-gradient(160deg,#1E1B4B 0%,#312E81 60%,#4C1D95 100%);border-radius:24px;padding:1.2rem;color:#FFFFFF;box-shadow:0 10px 0 #1E1B4B;border:2px solid #818CF8;">
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;margin-bottom:0.85rem;flex-wrap:wrap;">
                                <span style="font-weight:900;font-size:0.95rem;">🕹️ Escenario de Juego</span>
                                <div style="display:flex;gap:0.4rem;">
                                    <span style="background:#F59E0B;color:#1E293B;padding:0.22rem 0.65rem;border-radius:999px;font-size:0.76rem;font-weight:900;">
                                        🔥 <span x-text="rachaPrueba"></span>
                                    </span>
                                    <span style="background:#10B981;color:#FFFFFF;padding:0.22rem 0.65rem;border-radius:999px;font-size:0.76rem;font-weight:900;">
                                        ⭐ <span x-text="puntosPrueba"></span> XP
                                    </span>
                                </div>
                            </div>

                            <div style="display:flex;align-items:center;gap:0.75rem;background:rgba(255,255,255,0.12);padding:0.75rem;border-radius:16px;margin-bottom:0.8rem;">
                                <img
                                    src="{{ asset('assets/img/edm.png') }}"
                                    alt="Mascota"
                                    :class="reaccionMascota === 'happy' ? 'duo-mascot-happy' : (reaccionMascota === 'sad' ? 'duo-mascot-sad' : 'duo-mascot-idle')"
                                    style="width:52px;height:52px;object-fit:contain;background:#FFFFFF;border-radius:16px;padding:4px;flex-shrink:0;"
                                >
                                <div style="flex:1;min-width:0;">
                                    <div style="font-weight:900;font-size:1rem;color:#FFFFFF;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                        {{ trim($nombre_actividad) !== '' ? $nombre_actividad : 'Tu Nivel Mágico' }}
                                    </div>
                                    <div style="font-size:0.78rem;color:#C7D2FE;font-weight:700;">
                                        {{ $tipo_actividad }} · {{ $dificultad }} · {{ count($preguntas) }} fichas
                                    </div>
                                </div>
                                <img
                                    src="{{ $previewImagenUrl }}"
                                    alt="Portada"
                                    style="width:42px;height:42px;object-fit:contain;background:#FFFFFF;border-radius:12px;padding:3px;flex-shrink:0;"
                                >
                            </div>

                            @if ($tipo_actividad === 'Taller')
                                <div style="background:rgba(255,255,255,0.12);border:1.5px solid rgba(253,230,138,0.55);border-radius:18px;padding:0.85rem;margin-bottom:0.85rem;">
                                    <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;flex-wrap:wrap;margin-bottom:0.55rem;">
                                        <div style="display:flex;align-items:center;gap:0.5rem;">
                                            <img
                                                src="{{ asset('assets/img/libritoAct.png') }}"
                                                alt="Libro animado"
                                                :class="libroAbierto ? 'book-anim-active' : ''"
                                                style="width:36px;height:36px;object-fit:contain;background:#FEF3C7;border-radius:10px;padding:3px;"
                                            >
                                            <div>
                                                <div style="font-weight:900;font-size:0.84rem;color:#FDE68A;">
                                                    📖 {{ trim($titulo_lectura) !== '' ? $titulo_lectura : 'Cuento interactivo' }}
                                                </div>
                                                <div style="font-size:0.72rem;color:#E0E7FF;">
                                                    Animación de libro y escenas
                                                </div>
                                            </div>
                                        </div>

                                        <button
                                            type="button"
                                            x-on:click="reproducirEscenas()"
                                            class="game-btn-3d"
                                            style="background:#FBBF24;color:#1E293B;border:none;border-bottom:3px solid #D97706;border-radius:10px;padding:0.3rem 0.68rem;font-size:0.75rem;font-weight:900;cursor:pointer;"
                                        >
                                            ▶ Ver escenas
                                        </button>
                                    </div>

                                    <div
                                        :class="animandoEscena ? 'duo-mascot-happy' : ''"
                                        style="background:#FFFBEB;color:#1E1B4B;border-radius:14px;padding:0.65rem 0.8rem;font-size:0.84rem;font-weight:800;border-left:4px solid #F59E0B;"
                                        x-text="((($wire.escenas_animacion || '').split(/\r?\n/).map(s => s.trim()).filter(Boolean))[escenaActual]) || ($wire.texto_lectura || 'Pulsa Ver escenas para abrir el libro y ver la secuencia del cuento.')"
                                    ></div>
                                </div>
                            @endif

                            <div style="background:#FFFFFF;color:#0F172A;border-radius:18px;padding:0.9rem;">
                                <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;margin-bottom:0.45rem;">
                                    <span style="font-weight:900;font-size:0.92rem;color:#0F172A;">
                                        {{ trim($nuevaPregunta) !== '' ? $nuevaPregunta : 'Toca cada ficha para oír su sonido propio' }}
                                    </span>
                                    @if (trim($pistaVisual) !== '')
                                        <span style="background:#FEF3C7;color:#92400E;font-size:0.74rem;font-weight:900;padding:0.2rem 0.55rem;border-radius:999px;flex-shrink:0;">
                                            {{ $pistaVisual }}
                                        </span>
                                    @endif
                                </div>

                                @php
                                    $fichas3D = [
                                        ['letra' => 'A', 'emoji' => $emojiA ?: '😢', 'texto' => trim($opcionA) !== '' ? $opcionA : 'Tristeza', 'sonido' => $sonidoA, 'bg' => '#DBEAFE', 'border' => '#2563EB', 'shadow' => '#1D4ED8'],
                                        ['letra' => 'B', 'emoji' => $emojiB ?: '😄', 'texto' => trim($opcionB) !== '' ? $opcionB : 'Alegría', 'sonido' => $sonidoB, 'bg' => '#EDE9FE', 'border' => '#7C3AED', 'shadow' => '#5B21B6'],
                                    ];
                                    if (trim($opcionC) !== '') {
                                        $fichas3D[] = ['letra' => 'C', 'emoji' => $emojiC ?: '😠', 'texto' => trim($opcionC), 'sonido' => $sonidoC, 'bg' => '#FEF3C7', 'border' => '#F59E0B', 'shadow' => '#D97706'];
                                    }
                                    if (trim($opcionD) !== '') {
                                        $fichas3D[] = ['letra' => 'D', 'emoji' => $emojiD ?: '😌', 'texto' => trim($opcionD), 'sonido' => $sonidoD, 'bg' => '#D1FAE5', 'border' => '#10B981', 'shadow' => '#047857'];
                                    }
                                @endphp

                                <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0.65rem;margin-top:0.55rem;">
                                    @foreach ($fichas3D as $f)
                                        <button
                                            type="button"
                                            x-on:click="probarTarjeta('{{ $f['letra'] }}', @js($f['texto']), '{{ $f['sonido'] }}', @js($retroalimentacion))"
                                            class="game-btn-3d"
                                            style="background:{{ $f['bg'] }};border:2px solid {{ $f['border'] }};border-bottom:5px solid {{ $f['shadow'] }};border-radius:16px;padding:0.65rem 0.72rem;display:flex;align-items:center;justify-content:space-between;gap:0.45rem;cursor:pointer;text-align:left;color:#0F172A;font-weight:900;font-size:0.86rem;"
                                        >
                                            <span style="display:flex;align-items:center;gap:0.45rem;min-width:0;">
                                                <span class="duo-mascot-idle" style="font-size:1.35rem;line-height:1;">{{ $f['emoji'] }}</span>
                                                <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $f['texto'] }}</span>
                                            </span>
                                            <span style="font-size:0.68rem;background:rgba(15,23,42,0.08);padding:0.12rem 0.38rem;border-radius:6px;flex-shrink:0;">♪ {{ $f['sonido'] }}</span>
                                        </button>
                                    @endforeach
                                </div>

                                <template x-if="mensajePrueba !== ''">
                                    <div
                                        :class="estadoPrueba === 'ok' ? 'duo-mascot-happy' : 'duo-mascot-sad'"
                                        :style="estadoPrueba === 'ok'
                                            ? 'margin-top:0.75rem;padding:0.6rem 0.8rem;border-radius:12px;background:#DCFCE7;border:1.5px solid #4ADE80;color:#166534;font-size:0.82rem;font-weight:900;'
                                            : 'margin-top:0.75rem;padding:0.6rem 0.8rem;border-radius:12px;background:#FEE2E2;border:1.5px solid #F87171;color:#991B1B;font-size:0.82rem;font-weight:900;'"
                                        x-text="mensajePrueba"
                                    ></div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        <section class="act-card">
            <div class="act-toolbar">
                <h2>Actividades creadas</h2>

                <div class="act-filters">
                    <input
                        type="text"
                        wire:model.live.debounce.250ms="buscar"
                        placeholder="Buscar por nombre, asignatura o docente..."
                        class="act-input"
                    >
                    <select wire:model.live="filtroTipo" class="act-input" style="max-width: 190px;">
                        <option value="">Todos los tipos</option>
                        <option value="Gamificada">Gamificada</option>
                        <option value="Quiz">Quiz</option>
                        <option value="Trivia">Trivia</option>
                        <option value="Taller">Taller</option>
                    </select>
                </div>
            </div>

            <div class="act-table-wrap">
                <table class="act-table">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Imagen</th>
                            <th>Nombre actividad</th>
                            <th>Tipo</th>
                            <th>Retos / Pts</th>
                            <th>Asignatura</th>
                            <th>Docente</th>
                            <th style="text-align: right;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($actividades as $act)
                            <tr>
                                <td><strong>#{{ $act->codigo_actividad }}</strong></td>
                                <td>
                                    <img
                                        src="{{ $act->imagen_url }}"
                                        alt="{{ $act->nombre_actividad }}"
                                        style="width:36px;height:36px;object-fit:contain;border-radius:8px;background:#F8FAFC;padding:3px;border:1px solid #E2E8F0;"
                                    >
                                </td>
                                <td><strong>{{ $act->nombre_actividad }}</strong></td>
                                <td><span class="act-pill">{{ $act->tipo_actividad }}</span></td>
                                <td>{{ $act->total_preguntas }} retos · {{ $act->puntos_totales }} pts</td>
                                <td>{{ $act->codigo_asignatura }}</td>
                                <td>{{ $act->id_docente }}</td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <button
                                        type="button"
                                        wire:click="editar({{ $act->codigo_actividad }})"
                                        class="btn-row-edit"
                                    >
                                        Actualizar
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="eliminar({{ $act->codigo_actividad }})"
                                        wire:confirm="Estas seguro de eliminar esta activida, no hay vuelta atras"
                                        class="btn-row-delete"
                                    >
                                        Eliminar
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="act-empty">
                                    No hay actividades creadas todavía. Pulsa "+ Nueva actividad" para agregar la primera.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>