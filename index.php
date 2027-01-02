<?php
require_once __DIR__ . '/app/bootstrap.php';
?>
<!DOCTYPE html>
<html lang="es">
<?php
include 'template/header.php';
?>
<style>
    /* Marco de imagen: la foto se mantiene completa dentro del área */
    .card-curso>div:first-child {
        height: 220px;
        overflow: hidden;
        position: relative;
        background: #f7fbfc;
        border-radius: 12px 12px 0 0;
    }

    /* Imagen completa, sin recorte */
    .card-curso .card-img-top {
        width: 100%;
        height: 100%;
        object-fit: contain;
        object-position: center center;
        display: block;
        animation: flotacionTarjeta 3.8s ease-in-out infinite;
        transform-origin: center center;
        will-change: transform;
    }

    /* Subida y bajada suave, siempre dentro del marco */
    @keyframes flotacionTarjeta {

        0%,
        100% {
            transform: translateY(0);
        }

        50% {
            transform: translateY(-8px);
        }
    }

    /* Al pasar el mouse, se pausa en una posición ligeramente elevada */
    .card-curso:hover .card-img-top {
        animation-play-state: paused;
        transform: translateY(-5px);
        transition: transform .35s ease;
    }

    /* Accesibilidad: respeta la preferencia de reducir movimiento */
    @media (prefers-reduced-motion: reduce) {
        .card-curso .card-img-top {
            animation: none;
            transform: none;
        }
    }

    /* =========================================================
       CARRUSEL ELEGANTE DE CURSOS - HERO
       ========================================================= */

    .hero-cursos-carousel {
        position: relative;
        width: 100%;
        max-width: 520px;
        height: 390px;
        margin: 0 auto;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }

    .hero-cursos-slide {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;

        opacity: 0;
        transform: scale(.92) translateY(15px);
        filter: blur(3px);

        transition:
            opacity 1s ease,
            transform 1.2s cubic-bezier(.22, 1, .36, 1),
            filter 1s ease;

        pointer-events: none;
    }

    .hero-cursos-slide.active {
        opacity: 1;
        transform: scale(1) translateY(0);
        filter: blur(0);
        z-index: 2;
    }

    .hero-cursos-slide img {
        width: auto;
        max-width: 100%;
        max-height: 380px;

        object-fit: contain;
        border-radius: 20px;

        filter:
            drop-shadow(0 18px 35px rgba(0, 0, 0, .22));

        transition: transform 5s ease;
    }

    .hero-cursos-slide.active img {
        transform: scale(1.025);
    }

    /* Pequeño brillo elegante */
    .hero-cursos-carousel::after {
        content: "";
        position: absolute;
        width: 180px;
        height: 180px;
        border-radius: 50%;
        background: rgba(25, 181, 200, .12);
        filter: blur(45px);
        z-index: 0;
        pointer-events: none;
    }

    /* Indicadores */
    .hero-cursos-indicators {
        position: absolute;
        bottom: 5px;
        left: 50%;
        transform: translateX(-50%);
        display: flex;
        gap: 7px;
        z-index: 10;
    }

    .hero-cursos-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: rgba(255, 255, 255, .45);
        transition: all .4s ease;
    }

    .hero-cursos-dot.active {
        width: 22px;
        border-radius: 10px;
        background: #19B5C8;
    }

    /* Responsive */
    @media (max-width: 767px) {

        .hero-cursos-carousel {
            height: 320px;
            max-width: 100%;
        }

        .hero-cursos-slide img {
            max-height: 310px;
        }

    }

    /* Accesibilidad */
    @media (prefers-reduced-motion: reduce) {

        .hero-cursos-slide,
        .hero-cursos-slide img {
            transition: none !important;
        }

    }
</style>
<style>
    /* =====================================================
       HERO - CARRUSEL COVERFLOW GRANDE
       ===================================================== */

    .hero-coverflow {
        position: relative;
        width: 100%;
        max-width: 760px;
        height: 500px;
        margin: auto;

        display: flex;
        align-items: center;
        justify-content: center;

        overflow: visible;
    }

    .coverflow-track {
        position: relative;
        width: 100%;
        height: 100%;
    }

    .coverflow-slide {
        position: absolute;

        top: 50%;
        left: 50%;

        width: 380px;
        height: 460px;

        display: flex;
        align-items: center;
        justify-content: center;

        transform-origin: center center;

        transition:
            transform 1.2s cubic-bezier(.22, 1, .36, 1),
            opacity 1.1s ease,
            filter 1.1s ease;

        pointer-events: none;
    }

    .coverflow-slide img {
        width: 100%;
        height: 100%;

        object-fit: contain;

        border-radius: 24px;

        display: block;

        filter: drop-shadow(0 20px 40px rgba(0, 0, 0, .25));

        user-select: none;
    }


    /* =====================================================
       CENTRO — GRANDE Y NÍTIDO
       ===================================================== */

    .coverflow-slide.center {

        transform:
            translate(-50%, -50%) translateX(0) scale(1.05);

        opacity: 1;

        filter: blur(0);

        z-index: 5;
    }


    /* =====================================================
       IZQUIERDA — GRANDE, PERO DIFUMINADA
       ===================================================== */

    .coverflow-slide.left {

        transform:
            translate(-50%, -50%) translateX(-275px) scale(.78) rotateY(12deg);

        opacity: .32;

        filter: blur(5px);

        z-index: 2;
    }


    /* =====================================================
       DERECHA — GRANDE, PERO DIFUMINADA
       ===================================================== */

    .coverflow-slide.right {

        transform:
            translate(-50%, -50%) translateX(275px) scale(.78) rotateY(-12deg);

        opacity: .32;

        filter: blur(5px);

        z-index: 2;
    }


    /* =====================================================
       IMÁGENES FUERA DE VISTA
       ===================================================== */

    .coverflow-slide.hidden-left {

        transform:
            translate(-50%, -50%) translateX(-500px) scale(.60);

        opacity: 0;

        filter: blur(10px);

        z-index: 1;
    }

    .coverflow-slide.hidden-right {

        transform:
            translate(-50%, -50%) translateX(500px) scale(.60);

        opacity: 0;

        filter: blur(10px);

        z-index: 1;
    }


    /* =====================================================
       RESPONSIVE
       ===================================================== */

    @media (max-width: 767px) {

        .hero-coverflow {

            height: 380px;

            max-width: 100%;

        }

        .coverflow-slide {

            width: 290px;

            height: 350px;

        }

        .coverflow-slide.left {

            transform:
                translate(-50%, -50%) translateX(-175px) scale(.68) rotateY(12deg);

        }

        .coverflow-slide.right {

            transform:
                translate(-50%, -50%) translateX(175px) scale(.68) rotateY(-12deg);

        }

    }


    @media (prefers-reduced-motion: reduce) {

        .coverflow-slide {

            transition: none;

        }

    }

    .ubicacion {
        padding: 80px 0;
    }

    .ubicacion .map {
        width: 100%;
        overflow: hidden;
        border-radius: 16px;
        box-shadow: 0 15px 40px rgba(0, 0, 0, .15);
    }

    .ubicacion iframe {
        display: block;
        width: 100%;
        min-height: 450px;
    }

    @media (max-width: 767px) {

        .ubicacion {
            padding: 60px 15px;
        }

        .ubicacion iframe {
            min-height: 350px;
        }

    }
</style>

<body>

    <!-- NAVBAR -->
    <?php
    include 'template/nav.php';
    ?>

    <!-- HERO -->
    <section class="hero" id="inicio">

        <div class="container">
            <div class="row align-items-center">

                <!-- TEXTO -->
                <div class="col-md-6" data-aos="fade-right">

                    <h1 class="fw-bold mb-4" style="font-size: 3.2rem;">
                        Formación médica <br>
                        <span style="color:#ffffffcc;">real y profesional</span>
                    </h1>

                    <p class="mb-4" style="font-size: 1.1rem;">
                        Aprende con capacitaciones prácticas en salud:
                        anatomía, preparatoria para medicina, ecografía abdominal y gineco-obstétrica, y más.
                    </p>

                    <p>
                        Somos líderes en capacitaciones médicas en Chimbote y Nuevo Chimbote,
                        especializados en primeros auxilios, RCP e inyectoterapia.
                        "Cursos en Chimbote"
                        "Primeros auxilios Chimbote"
                        "RCP Chimbote"
                        "Capacitaciones médicas en Nuevo Chimbote"
                    </p>
                    <div class="d-flex gap-3">

                        <button onclick="abrirFormulario('Morfofuncional / Anatomía I')" class="btn-especial">
                            Matricularme
                        </button>
                    </div>

                </div>


                <!-- IMAGEN -->
                <!-- CARRUSEL DE CURSOS -->
                <!-- CARRUSEL COVERFLOW DE CURSOS -->
                <div class="col-md-6 text-center pt-2" data-aos="fade-left">

                    <div class="hero-coverflow">

                        <div class="coverflow-track">

                            <div class="coverflow-slide">
                                <img src="img/3meses.png" alt="Curso Taller Especializado en Salud">
                            </div>

                            <div class="coverflow-slide">
                                <img src="img/morfofuncional.jpeg" alt="Curso Morfofuncional / Anatomía I">
                            </div>

                            <div class="coverflow-slide">
                                <img src="img/preparatoria.jpeg" alt="Preparatoria para Medicina">
                            </div>

                            <div class="coverflow-slide">
                                <img src="img/ecografia_gineco.jpeg" alt="Curso de Ecografía Gineco-Obstétrica Básica">
                            </div>

                            <div class="coverflow-slide">
                                <img src="img/ecografia_abdominal.jpg" alt="Curso de Ecografía Abdominal Básica">
                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </section>





    <!-- CURSOS -->
    <section class="cursos" id="cursos">

        <div class="container">

            <h2 class="text-center section-title mb-5">
                Nuestros Cursos
            </h2>

            <div class="row g-4">

                <!-- MORFOFUNCIONAL / ANATOMÍA I -->
                <div class="col-md-4 d-flex" data-aos="fade-up">
                    <div class="card card-curso w-100"
                        onclick="abrirFormulario('Morfofuncional / Anatomía I')"
                        style="cursor:pointer; border:2px solid #19B5C8; box-shadow:0 15px 40px rgba(25,181,200,.20);">

                        <div style="position: relative;">
                            <img src="img/morfofuncional.jpeg" class="card-img-top" alt="Curso Morfofuncional / Anatomía I">
                            <div class="card-img-overlay-custom"></div>

                            <span style="
                                        background:#19B5C8;
                                        color:white;
                                        padding:6px 12px;
                                        border-radius:20px;
                                        font-size:12px;
                                        position:absolute;
                                        top:10px;
                                        left:10px;
                                        font-weight:bold;">
                                🩺 ACTIVO
                            </span>
                        </div>

                        <div class="card-body">
                            <div>
                                <div class="icono-curso mb-2">
                                    <i class="fa-solid fa-bone"></i>
                                </div>

                                <h5 class="fw-bold">
                                    Morfofuncional / Anatomía I
                                </h5>

                                <p class="text-muted">
                                    ¡Fortalece tus conocimientos en Anatomía! Curso exclusivo para Chimbote,
                                    dirigido a estudiantes o pre-estudiantes de Medicina.
                                </p>

                                <hr>

                                <ul style="text-align:left;">
                                    <li class="text-muted">
                                        ✅ Docente: Dr. Ronald Huerta
                                    </li>
                                    <li class="text-muted">
                                        ✅ Dirigido a estudiantes o pre-estudiantes de Medicina
                                    </li>
                                    <li class="text-muted">
                                        ✅ Modalidad teórico-práctico presencial
                                    </li>
                                    <li class="text-muted">
                                        ✅ Clases 2 veces por semana: miércoles y viernes
                                    </li>
                                    <li class="text-muted">
                                        ✅ Horario: 10:00 a.m. – 1:00 p.m.
                                    </li>
                                    <li class="text-muted">
                                        ✅ Duración: 12 semanas
                                    </li>
                                </ul>

                                <hr>

                                <p class="text-muted mb-1">
                                    <strong>📅 Inicio:</strong> 6 de enero
                                </p>

                                <p class="text-muted mb-1">
                                    <strong>📍 Lugar:</strong> Urb. Santa Rosa F'30 – Nuevo Chimbote
                                </p>

                                <p class="text-muted mb-2">
                                    <strong>📍 Modalidad:</strong> Presencial
                                </p>

                                <div style="
                                        background:#e8fff1;
                                        border-left:4px solid #00c853;
                                        padding:12px;
                                        border-radius:10px;
                                        margin-bottom:15px;
                                        text-align:center;">

                                    <div style="
                                        color:#0d6efd;
                                        font-size:32px;
                                        font-weight:800;
                                        line-height:1.2;">
                                        S/850
                                    </div>

                                    <div style="
                                            color:#198754;
                                            font-size:13px;
                                            font-weight:bold;">
                                        ✅ Certificado incluido
                                    </div>
                                </div>

                                <p style="color:#198754; font-size:13px; font-weight:bold; text-align:center;">
                                    📲 Informes: WhatsApp 982 153 926
                                </p>

                                <p style="color:#dc3545; font-size:13px; font-weight:bold; text-align:center;">
                                    ⚠️ Cupos limitados
                                </p>
                            </div>

                            <button class="btn btn-curso text-white w-100">
                                🩺 Inscribirme ahora
                            </button>
                        </div>

                    </div>
                </div>

                <!-- PREPARATORIA PARA MEDICINA -->
                <div class="col-md-4 d-flex" data-aos="fade-up">
                    <div class="card card-curso w-100"
                        onclick="abrirFormulario('Preparatoria para Medicina')"
                        style="cursor:pointer; border:2px solid #19B5C8; box-shadow:0 15px 40px rgba(25,181,200,.20);">

                        <div style="position: relative;">
                            <img src="img/preparatoria.jpeg" class="card-img-top" alt="Preparatoria para Medicina">
                            <div class="card-img-overlay-custom"></div>

                            <span style="
                                        background:#19B5C8;
                                        color:white;
                                        padding:6px 12px;
                                        border-radius:20px;
                                        font-size:12px;
                                        position:absolute;
                                        top:10px;
                                        left:10px;
                                        font-weight:bold;">
                                🎓 ACTIVO
                            </span>
                        </div>

                        <div class="card-body">
                            <div>
                                <div class="icono-curso mb-2">
                                    <i class="fa-solid fa-user-graduate"></i>
                                </div>

                                <h5 class="fw-bold">
                                    Preparatoria para Medicina
                                </h5>

                                <p class="text-muted">
                                    ¡Tu futuro en Medicina comienza aquí! Prepárate desde ahora para alcanzar tus metas.
                                </p>

                                <hr>

                                <strong>🎯 Dirigido a:</strong>
                                <ul style="text-align:left;">
                                    <li class="text-muted">
                                        ✅ Estudiantes de 3.º, 4.º y 5.º de secundaria
                                    </li>
                                    <li class="text-muted">
                                        ✅ Egresados de secundaria que desean ingresar a la carrera de Medicina
                                    </li>
                                </ul>

                                <hr>

                                <strong>🔬 Áreas de aprendizaje:</strong>
                                <ul style="text-align:left;">
                                    <li class="text-muted">🧬 Biología</li>
                                    <li class="text-muted">🩺 Anatomía y Fisiología</li>
                                    <li class="text-muted">⚛️ Física</li>
                                    <li class="text-muted">🧪 Química</li>
                                    <li class="text-muted">📐 Matemática</li>
                                </ul>

                                <hr>

                                <p class="text-muted">
                                    📖 <strong>Desarrollo de acuerdo a los prospectos de admisión de:</strong><br>
                                    UPCH, UNT y UNS
                                </p>

                                <hr>

                                <p class="text-muted mb-1">
                                    <strong>📅 Inicio:</strong> 6 de enero
                                </p>

                                <p class="text-muted mb-1">
                                    <strong>⏰ Horario:</strong> Lunes, miércoles y viernes: 3:00 p.m. – 7:00 p.m.
                                </p>

                                <p class="text-muted mb-1">
                                    <strong>📆 Duración:</strong> 16 semanas
                                </p>

                                <p class="text-muted mb-1">
                                    <strong>📍 Lugar:</strong> Urb. Santa Rosa F-30, Nuevo Chimbote
                                    (a media cuadra de Clínica Bahía)
                                </p>

                                <p class="text-muted mb-2">
                                    <strong>📍 Modalidad:</strong> Presencial
                                </p>

                                <span class="badge-curso mb-3 d-inline-block" style="font-size:16px;">
                                    Mensual: S/300 · Completo: S/850
                                </span>

                                <p style="color:#198754; font-size:13px; font-weight:bold; text-align:center;">
                                    📲 Informes: WhatsApp 982 153 926
                                </p>

                                <p style="color:#dc3545; font-size:13px; font-weight:bold; text-align:center;">
                                    ⚠️ Cupos limitados
                                </p>
                            </div>

                            <button class="btn btn-curso text-white w-100">
                                🎓 Inscribirme ahora
                            </button>
                        </div>

                    </div>
                </div>

                <!-- ECOGRAFÍA GINECO-OBSTÉTRICA BÁSICA -->
                <div class="col-md-4 d-flex" data-aos="fade-up">
                    <div class="card card-curso w-100"
                        onclick="abrirFormulario('Ecografía Gineco-Obstétrica Básica')"
                        style="cursor:pointer; border:2px solid #19B5C8; box-shadow:0 15px 40px rgba(25,181,200,.20);">

                        <div style="position: relative;">
                            <img src="img/ecografia_gineco.jpeg" class="card-img-top" alt="Curso de Ecografía Gineco-Obstétrica Básica">
                            <div class="card-img-overlay-custom"></div>

                            <span style="
                                        background:#19B5C8;
                                        color:white;
                                        padding:6px 12px;
                                        border-radius:20px;
                                        font-size:12px;
                                        position:absolute;
                                        top:10px;
                                        left:10px;
                                        font-weight:bold;">
                                🩺 ACTIVO
                            </span>
                        </div>

                        <div class="card-body">
                            <div>
                                <div class="icono-curso mb-2">
                                    <i class="fa-solid fa-wave-square"></i>
                                </div>

                                <h5 class="fw-bold">
                                    Ecografía Gineco-Obstétrica Básica
                                </h5>

                                <p class="text-muted">
                                    Curso intensivo 100% presencial, dirigido por el Dr. Ronald Huerta,
                                    médico especialista en Radiología.
                                </p>

                                <hr>

                                <ul style="text-align:left;">
                                    <li class="text-muted">
                                        ✅ Dirigido a preinternos e internos de Medicina, médicos generales y especialistas en Cirugía General
                                    </li>
                                    <li class="text-muted">
                                        ✅ Teoría: martes de 5:00 p.m. a 8:00 p.m.
                                    </li>
                                    <li class="text-muted">
                                        ✅ Prácticas: jueves (turnos: 10:00 a.m. – 1:00 p.m. o 4:00 p.m. – 7:00 p.m.)
                                    </li>
                                    <li class="text-muted">
                                        ✅ Grupos: máximo 4 participantes por horario
                                    </li>
                                    <li class="text-muted">
                                        ✅ Cada participante maneja su propio ecógrafo durante las prácticas y talleres
                                    </li>
                                    <li class="text-muted">
                                        ✅ Certificado físico y digital validado por QR
                                    </li>
                                </ul>

                                <hr>

                                <p class="text-muted mb-1">
                                    <strong>📅 Inicio:</strong> sábado 09 de enero de 2027 (11:00 a.m. – 1:00 p.m.)
                                </p>

                                <p class="text-muted mb-1">
                                    <strong>📆 Duración:</strong> 7 semanas
                                </p>

                                <p class="text-muted mb-1">
                                    <strong>📍 Lugar:</strong> Urb. Santa Rosa F'30 – Nuevo Chimbote
                                </p>

                                <p class="text-muted mb-2">
                                    <strong>📍 Modalidad:</strong> 100% presencial
                                </p>

                                <div style="
                                        background:#e8fff1;
                                        border-left:4px solid #00c853;
                                        padding:12px;
                                        border-radius:10px;
                                        margin-bottom:15px;
                                        text-align:center;">

                                    <div style="
                                        color:#0d6efd;
                                        font-size:30px;
                                        font-weight:800;
                                        line-height:1.2;">
                                        S/900
                                    </div>

                                    <div style="
                                            color:#198754;
                                            font-size:13px;
                                            font-weight:bold;">
                                        Pago al contado · En 2 cuotas: S/500 + S/450 (total S/950)
                                    </div>
                                </div>

                                <p style="color:#198754; font-size:13px; font-weight:bold; text-align:center;">
                                    📲 Informes: WhatsApp 982 153 926
                                </p>

                                <p style="color:#dc3545; font-size:13px; font-weight:bold; text-align:center;">
                                    ⚠️ Vacantes limitadas: 12 participantes
                                </p>
                            </div>

                            <button class="btn btn-curso text-white w-100">
                                🩺 Inscribirme ahora
                            </button>
                        </div>

                    </div>
                </div>

                <!-- ECOGRAFÍA ABDOMINAL BÁSICA -->
                <div class="col-md-4 d-flex" data-aos="fade-up">
                    <div class="card card-curso w-100"
                        onclick="abrirFormulario('Ecografía Abdominal Básica')"
                        style="cursor:pointer; border:2px solid #19B5C8; box-shadow:0 15px 40px rgba(25,181,200,.20);">

                        <div style="position: relative;">
                            <img src="img/ecografia_abdominal.jpg" class="card-img-top" alt="Curso de Ecografía Abdominal Básica">
                            <div class="card-img-overlay-custom"></div>

                            <span style="
                                        background:#19B5C8;
                                        color:white;
                                        padding:6px 12px;
                                        border-radius:20px;
                                        font-size:12px;
                                        position:absolute;
                                        top:10px;
                                        left:10px;
                                        font-weight:bold;">
                                🩺 ACTIVO
                            </span>
                        </div>

                        <div class="card-body">
                            <div>
                                <div class="icono-curso mb-2">
                                    <i class="fa-solid fa-wave-square"></i>
                                </div>

                                <h5 class="fw-bold">
                                    Ecografía Abdominal Básica
                                </h5>

                                <p class="text-muted">
                                    Curso intensivo 100% presencial, con taller de ecógrafo personal,
                                    dirigido por el Dr. Ronald Huerta, especialista en Radiología.
                                </p>

                                <hr>

                                <ul style="text-align:left;">
                                    <li class="text-muted">
                                        ✅ Dirigido a preinternos e internos de Medicina, médicos generales y especialistas en Cirugía General
                                    </li>
                                    <li class="text-muted">
                                        ✅ Teoría: lunes
                                    </li>
                                    <li class="text-muted">
                                        ✅ Prácticas: miércoles y viernes (turnos: 11:00 a.m. – 1:00 p.m. / 4:00 p.m. – 6:00 p.m. / 6:00 p.m. – 8:00 p.m.)
                                    </li>
                                    <li class="text-muted">
                                        ✅ Grupos: máximo 4 participantes por horario
                                    </li>
                                    <li class="text-muted">
                                        ✅ Cada participante maneja su propio ecógrafo durante las prácticas, talleres y campañas ecográficas
                                    </li>
                                    <li class="text-muted">
                                        ✅ Certificado físico y digital validado por QR
                                    </li>
                                </ul>

                                <hr>

                                <p class="text-muted mb-1">
                                    <strong>📅 Inicio:</strong> sábado 09 de enero de 2027 (9:00 a.m. – 11:00 a.m.)
                                </p>

                                <p class="text-muted mb-1">
                                    <strong>📆 Duración:</strong> 7 semanas
                                </p>

                                <p class="text-muted mb-1">
                                    <strong>📍 Lugar:</strong> Urb. Santa Rosa F'30 – Nuevo Chimbote
                                </p>

                                <p class="text-muted mb-2">
                                    <strong>📍 Modalidad:</strong> 100% presencial
                                </p>

                                <div style="
                                        background:#e8fff1;
                                        border-left:4px solid #00c853;
                                        padding:12px;
                                        border-radius:10px;
                                        margin-bottom:15px;
                                        text-align:center;">

                                    <div style="
                                        color:#0d6efd;
                                        font-size:30px;
                                        font-weight:800;
                                        line-height:1.2;">
                                        S/900
                                    </div>

                                    <div style="
                                            color:#198754;
                                            font-size:13px;
                                            font-weight:bold;">
                                        Pago al contado · En 2 cuotas: S/500 + S/450 (total S/950)
                                    </div>
                                </div>

                                <p style="color:#198754; font-size:13px; font-weight:bold; text-align:center;">
                                    📲 Informes: WhatsApp 982 153 926
                                </p>

                                <p style="color:#dc3545; font-size:13px; font-weight:bold; text-align:center;">
                                    ⚠️ Vacantes limitadas: 12 participantes
                                </p>
                            </div>

                            <button class="btn btn-curso text-white w-100">
                                🩺 Inscribirme ahora
                            </button>
                        </div>

                    </div>
                </div>

                <!-- CURSO TALLER ESPECIALIZADO EN SALUD -->
                <div class="col-md-4 d-flex" data-aos="fade-up">
                    <div class="card card-curso w-100"
                        onclick="abrirFormulario('Curso Taller Especializado en Salud')"
                        style="cursor:pointer; border:2px solid #f4b400; box-shadow:0 15px 40px rgba(244,180,0,.25);">

                        <div style="position: relative;">
                            <img src="img/3meses.png" class="card-img-top" alt="Curso Taller Especializado en Salud">
                            <div class="card-img-overlay-custom"></div>

                            <span style="
                                        background:linear-gradient(135deg,#f4b400,#ff6f00);
                                        color:white;
                                        padding:6px 12px;
                                        border-radius:20px;
                                        font-size:12px;
                                        position:absolute;
                                        top:10px;
                                        left:10px;
                                        font-weight:bold;">
                                ⭐ PROGRAMA PREMIUM
                            </span>
                        </div>

                        <div class="card-body">
                            <div>
                                <div class="icono-curso mb-2">
                                    <i class="fa-solid fa-user-doctor"></i>
                                </div>

                                <h5 class="fw-bold">
                                    Curso Taller Especializado en Salud
                                </h5>

                                <p class="text-muted">
                                    Formación intensiva orientada al desarrollo de competencias clínicas reales,
                                    diseñada para estudiantes y profesionales que desean destacar en el sector salud.
                                </p>

                                <hr>

                                <ul style="text-align:left;">
                                    <li class="text-muted">
                                        ✅ Inyectoterapia Básica y Avanzada
                                    </li>
                                    <li class="text-muted">
                                        ✅ Primeros Auxilios y Atención de Emergencias
                                    </li>
                                    <li class="text-muted">
                                        ✅ RCP Básico y Soporte Inicial
                                    </li>
                                    <li class="text-muted">
                                        ✅ Heridas y Suturas
                                    </li>
                                    <li class="text-muted">
                                        ✅ 100% práctico con entrenamiento supervisado
                                    </li>
                                    <li class="text-muted">
                                        ✅ Certificado + materiales incluidos
                                    </li>
                                </ul>

                                <hr>

                                <p class="text-muted mb-1">
                                    <strong>📆 Duración:</strong> 3 meses
                                </p>

                                <p class="text-muted mb-1">
                                    <strong>📅 Días:</strong> Lunes, miércoles o viernes (tú eliges)
                                </p>

                                <p class="text-muted mb-1">
                                    <strong>⏰ Horario:</strong> 4:00 p.m. – 7:00 p.m.
                                </p>

                                <p class="text-muted mb-1">
                                    <strong>📍 Lugar:</strong> Urb. Santa Rosa F'30 – Nuevo Chimbote
                                </p>

                                <p class="text-muted mb-2">
                                    <strong>📍 Modalidad:</strong> Presencial
                                </p>

                                <div style="
                                        background:#e8fff1;
                                        border-left:4px solid #00c853;
                                        padding:12px;
                                        border-radius:10px;
                                        margin-bottom:15px;
                                        text-align:center;">

                                    <div style="
                                        color:#0d6efd;
                                        font-size:30px;
                                        font-weight:800;
                                        line-height:1.2;">
                                        S/120
                                    </div>

                                    <div style="
                                            color:#198754;
                                            font-size:13px;
                                            font-weight:bold;">
                                        Mensual · Inversión total: S/300
                                    </div>
                                </div>

                                <p style="color:#198754; font-size:13px; font-weight:bold; text-align:center;">
                                    📲 Informes: WhatsApp 982 153 926
                                </p>

                                <p style="color:#dc3545; font-size:13px; font-weight:bold; text-align:center;">
                                    ⚠️ Vacantes limitadas
                                </p>
                            </div>

                            <button class="btn btn-curso text-white w-100">
                                ⭐ Reservar mi vacante
                            </button>
                        </div>

                    </div>
                </div>

            </div>

        </div>

    </section>

    <br>
    <div class="container">
        <hr>
    </div><br>
    <!-- QUIENES SOMOS -->
    <section class="quienes" id="quienes">
        <div class="container">

            <div class="quienes-box">

                <div class="row align-items-center">

                    <!-- TEXTO -->
                    <div class="col-md-6" data-aos="fade-right">

                        <h2 class="mb-4">¿Quiénes somos?</h2>

                        <p class="mb-3">
                            En <strong>Capacitaciones Médicas Bahía</strong> nos especializamos en la formación práctica
                            en salud,
                            preparando a estudiantes y público en general con conocimientos reales que pueden aplicar
                            desde el primer día.
                        </p>

                        <p class="mb-4">
                            Nuestro enfoque no es solo enseñar teoría, sino desarrollar habilidades que marcan la
                            diferencia
                            en situaciones reales, desde emergencias hasta procedimientos clínicos.
                        </p>

                        <div class="quienes-item">
                            <i class="fa-solid fa-check-circle quienes-icon"></i>
                            <p>Capacitaciones 100% prácticas</p>
                        </div>

                        <div class="quienes-item">
                            <i class="fa-solid fa-check-circle quienes-icon"></i>
                            <p>Docentes con experiencia clínica y universitaria</p>
                        </div>

                        <div class="quienes-item">
                            <i class="fa-solid fa-check-circle quienes-icon"></i>
                            <p>Enfoque en habilidades reales, no solo teoría</p>
                        </div>

                        <div class="quienes-item">
                            <i class="fa-solid fa-check-circle quienes-icon"></i>
                            <p>Formación accesible y de alto impacto</p>
                        </div>

                        <!-- ESTADISTICAS -->
                        <div class="stats-box">
                            <div class="stat">
                                <h3>+500</h3>
                                <p>Alumnos capacitados</p>
                            </div>
                            <div class="stat">
                                <h3>+10</h3>
                                <p>Cursos dictados</p>
                            </div>
                            <div class="stat">
                                <h3>100%</h3>
                                <p>Práctico</p>
                            </div>
                        </div>

                    </div>

                    <!-- IMAGEN -->
                    <div class="col-md-6 text-center" data-aos="fade-left">

                        <div class="img-container">
                            <img src="img/quienes_somos.PNG" class="img-fluid img-animada">
                        </div>

                    </div>

                </div>

            </div>
        </div>
    </section>


    <!-- MODAL FORMULARIO -->
    <div class="modal fade" id="modalFormulario">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">

                <!-- HEADER -->
                <div class="modal-header">
                    <h5 class="modal-title">
                        🎓 Registro de Matrícula
                    </h5>
                    <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <!-- BODY -->
                <div class="modal-body p-4">

                    <p class="text-muted mb-4" style="font-size: 0.9rem;">
                    <h5 style="color: #dc3545;">Estos datos saldrán en tu certificado</h5>
                    Completa tus datos para reservar tu vacante en el curso.
                    <br>
                    </p>

                    <form action="guardar.php" method="POST">

                        <div class="row">

                            <div class="col-md-6 mb-3">
                                <label>Nombre</label>
                                <input name="nombre" type="text" class="form-control" placeholder="Ej. Juan" required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label>Apellido</label>
                                <input name="apellido" type="text" class="form-control" placeholder="Ej. Pérez"
                                    required>
                            </div>

                        </div>

                        <div class="row">

                            <div class="col-md-6 mb-3">
                                <label>DNI / CARNET DE EXTRANJERIA</label>
                                <input name="dni" type="text" class="form-control" placeholder="12345678" required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label>Teléfono</label>
                                <input name="telefono" type="text" class="form-control" placeholder="987654321"
                                    required>
                            </div>

                        </div>

                        <div class="mb-3">
                            <label>Correo electrónico</label>
                            <input type="email" name="correo" class="form-control" placeholder="correo@email.com"
                                required>
                        </div>

                        <div class="mb-4">
                            <label>Curso seleccionado</label>

                            <select class="form-control" id="cursoSelect" name="curso">

                                <optgroup label="🟢 Cursos Disponibles">
                                    <option>Curso Taller Especializado en Salud</option>
                                    <option>Morfofuncional / Anatomía I</option>
                                    <option>Preparatoria para Medicina</option>
                                    <option>Ecografía Gineco-Obstétrica Básica</option>
                                    <option>Ecografía Abdominal Básica</option>
                                </optgroup>

                            </select>
                        </div>

                        <!-- CTA -->
                        <button type="submit" class="btn btn-submit w-100 text-white">
                            🚀 Reservar mi vacante
                        </button>

                    </form>

                </div>

            </div>
        </div>
    </div>



    <!-- NAVBAR -->
    <?php
    include 'template/script.php';
    ?>
    <?php $flash = consume_flash();
    if ($flash): ?>
        <script>
            document.addEventListener("DOMContentLoaded", function() {
                Swal.fire({
                    icon: <?= json_encode($flash['type']) ?>,
                    title: <?= json_encode($flash['title'], JSON_UNESCAPED_UNICODE) ?>,
                    text: <?= json_encode($flash['message'], JSON_UNESCAPED_UNICODE) ?>,
                    confirmButtonColor: '#0d6efd'
                });
            });
        </script>
    <?php endif; ?>
    <script>
        document.addEventListener("DOMContentLoaded", function() {

            const slides = document.querySelectorAll(".hero-cursos-slide");
            const indicators = document.querySelector(".hero-cursos-indicators");

            if (!slides.length || !indicators) return;

            let current = 0;
            let interval;

            /* Crear indicadores automáticamente */
            slides.forEach((_, index) => {

                const dot = document.createElement("span");

                dot.className = "hero-cursos-dot";

                if (index === 0) {
                    dot.classList.add("active");
                }

                dot.addEventListener("click", function() {
                    goToSlide(index);
                    restartCarousel();
                });

                indicators.appendChild(dot);
            });

            const dots = document.querySelectorAll(".hero-cursos-dot");

            function goToSlide(index) {

                slides[current].classList.remove("active");
                dots[current].classList.remove("active");

                current = index;

                slides[current].classList.add("active");
                dots[current].classList.add("active");
            }

            function nextSlide() {

                const next = (current + 1) % slides.length;

                goToSlide(next);
            }

            function startCarousel() {

                interval = setInterval(nextSlide, 4500);

            }

            function restartCarousel() {

                clearInterval(interval);

                startCarousel();

            }

            startCarousel();

        });
    </script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {

            const slides = document.querySelectorAll(".coverflow-slide");

            if (!slides.length) return;

            let current = 0;

            function actualizarCarrusel() {

                const total = slides.length;

                slides.forEach(function(slide, index) {

                    slide.className = "coverflow-slide";

                    let position = (index - current + total) % total;

                    /*
                     * 0 = centro
                     * 1 = derecha
                     * total-1 = izquierda
                     */

                    if (position === 0) {

                        slide.classList.add("center");

                    } else if (position === 1) {

                        slide.classList.add("right");

                    } else if (position === total - 1) {

                        slide.classList.add("left");

                    } else if (position === 2) {

                        slide.classList.add("hidden-right");

                    } else {

                        slide.classList.add("hidden-left");

                    }

                });

            }

            actualizarCarrusel();


            /* ============================================
               CAMBIO AUTOMÁTICO
               ============================================ */

            setInterval(function() {

                current++;

                if (current >= slides.length) {
                    current = 0;
                }

                actualizarCarrusel();

            }, 4000);

        });
    </script>
</body>

</html>