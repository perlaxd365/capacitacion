<?php

namespace App\Ai;

final class CourseCatalog
{
    public const ENROLLMENT_URL = 'https://capacitacion.clinica-bahia.com/#matricula';
    public const INFORMATION_PHONE = '51982153926';

    /**
     * Catálogo activo publicado en la web de Capacitaciones Médicas Bahía.
     *
     * Si cambian precios, fechas o horarios en la web, actualizar este archivo
     * para que el agente responda con la misma información.
     */
    public static function all(): array
    {
        return [
            [
                'slug' => 'morfofuncional-anatomia-i',
                'name' => 'Morfofuncional / Anatomía I',
                'status' => 'active',
                'summary' => 'Fortalece tus conocimientos en Anatomía. Curso exclusivo para Chimbote, dirigido a estudiantes o pre-estudiantes de Medicina.',
                'teacher' => 'Dr. Ronald Huerta',
                'audience' => [
                    'Estudiantes o pre-estudiantes de Medicina',
                ],
                'modality' => 'Presencial, teórico-práctico',
                'schedule' => [
                    'Clases 2 veces por semana: miércoles y viernes',
                    'Horario: 10:00 a.m. a 1:00 p.m.',
                ],
                'duration' => '12 semanas',
                'start' => '6 de enero de 2027',
                'location' => 'Urb. Santa Rosa F-30, Nuevo Chimbote',
                'price' => 'S/ 850',
                'payment' => 'Pago completo: S/ 850',
                'includes' => [
                    'Certificado incluido',
                ],
                'availability_note' => 'La página indica cupos limitados; no se puede confirmar disponibilidad exacta desde el chat.',
                'enrollment_url' => self::ENROLLMENT_URL,
            ],
            [
                'slug' => 'preparatoria-para-medicina',
                'name' => 'Preparatoria para Medicina',
                'status' => 'active',
                'summary' => 'Preparación para alcanzar tus metas de ingresar a la carrera de Medicina.',
                'teacher' => null,
                'audience' => [
                    'Estudiantes de 3.º, 4.º y 5.º de secundaria',
                    'Egresados de secundaria que desean ingresar a Medicina',
                ],
                'subjects' => [
                    'Biología',
                    'Anatomía y Fisiología',
                    'Física',
                    'Química',
                    'Matemática',
                ],
                'curriculum_note' => 'Desarrollo de acuerdo con los prospectos de admisión de UPCH, UNT y UNS.',
                'modality' => 'Presencial',
                'schedule' => [
                    'Lunes, miércoles y viernes',
                    'Horario: 3:00 p.m. a 7:00 p.m.',
                ],
                'duration' => '16 semanas',
                'start' => '6 de enero de 2027',
                'location' => 'Urb. Santa Rosa F-30, Nuevo Chimbote (a media cuadra de Clínica Bahía)',
                'price' => 'Mensual: S/ 300 · Curso completo: S/ 850',
                'payment' => 'Mensualidad: S/ 300. Pago completo: S/ 850',
                'includes' => [],
                'availability_note' => 'La página indica cupos limitados; no se puede confirmar disponibilidad exacta desde el chat.',
                'enrollment_url' => self::ENROLLMENT_URL,
            ],
            [
                'slug' => 'ecografia-gineco-obstetrica-basica',
                'name' => 'Ecografía Gineco-Obstétrica Básica',
                'status' => 'active',
                'summary' => 'Curso intensivo 100% presencial dirigido por el Dr. Ronald Huerta, médico especialista en Radiología.',
                'teacher' => 'Dr. Ronald Huerta, especialista en Radiología',
                'audience' => [
                    'Preinternos e internos de Medicina',
                    'Médicos generales',
                    'Especialistas en Cirugía General',
                ],
                'modality' => '100% presencial',
                'schedule' => [
                    'Teoría: martes de 5:00 p.m. a 8:00 p.m.',
                    'Prácticas: jueves en turnos de 10:00 a.m. a 1:00 p.m. o de 4:00 p.m. a 7:00 p.m.',
                    'Máximo 4 participantes por horario',
                    'Cada participante maneja su propio ecógrafo durante las prácticas y talleres',
                ],
                'duration' => '7 semanas',
                'start' => 'Sábado 9 de enero de 2027, de 11:00 a.m. a 1:00 p.m.',
                'location' => 'Urb. Santa Rosa F-30, Nuevo Chimbote',
                'price' => 'S/ 900 al contado · 2 cuotas de S/ 500 + S/ 450 (total S/ 950)',
                'payment' => 'Pago al contado: S/ 900. En 2 cuotas: S/ 500 + S/ 450 (total S/ 950).',
                'includes' => [
                    'Certificado físico y digital validado por QR',
                ],
                'availability_note' => 'La página indica 12 vacantes; no se puede confirmar disponibilidad exacta desde el chat.',
                'enrollment_url' => self::ENROLLMENT_URL,
            ],
            [
                'slug' => 'ecografia-abdominal-basica',
                'name' => 'Ecografía Abdominal Básica',
                'status' => 'active',
                'summary' => 'Curso intensivo 100% presencial con taller de ecógrafo personal, dirigido por el Dr. Ronald Huerta, especialista en Radiología.',
                'teacher' => 'Dr. Ronald Huerta, especialista en Radiología',
                'audience' => [
                    'Preinternos e internos de Medicina',
                    'Médicos generales',
                    'Especialistas en Cirugía General',
                ],
                'modality' => '100% presencial',
                'schedule' => [
                    'Teoría: lunes',
                    'Prácticas: miércoles y viernes en turnos de 11:00 a.m. a 1:00 p.m., de 4:00 p.m. a 6:00 p.m. o de 6:00 p.m. a 8:00 p.m.',
                    'Máximo 4 participantes por horario',
                    'Cada participante maneja su propio ecógrafo durante las prácticas, talleres y campañas ecográficas',
                ],
                'duration' => '7 semanas',
                'start' => 'Sábado 9 de enero de 2027, de 9:00 a.m. a 11:00 a.m.',
                'location' => 'Urb. Santa Rosa F-30, Nuevo Chimbote',
                'price' => 'S/ 900 al contado · 2 cuotas de S/ 500 + S/ 450 (total S/ 950)',
                'payment' => 'Pago al contado: S/ 900. En 2 cuotas: S/ 500 + S/ 450 (total S/ 950).',
                'includes' => [
                    'Certificado físico y digital validado por QR',
                ],
                'availability_note' => 'La página indica 12 vacantes; no se puede confirmar disponibilidad exacta desde el chat.',
                'enrollment_url' => self::ENROLLMENT_URL,
            ],
            [
                'slug' => 'taller-especializado-en-salud',
                'name' => 'Curso Taller Especializado en Salud',
                'status' => 'active',
                'summary' => 'Formación intensiva orientada al desarrollo de competencias clínicas reales, diseñada para estudiantes y profesionales que desean destacar en el sector salud.',
                'teacher' => null,
                'audience' => [
                    'Estudiantes y profesionales del sector salud',
                ],
                'topics' => [
                    'Inyectoterapia Básica y Avanzada',
                    'Primeros Auxilios y Atención de Emergencias',
                    'RCP Básico y Soporte Inicial',
                    'Heridas y Suturas',
                    '100% práctico con entrenamiento supervisado',
                ],
                'modality' => 'Presencial',
                'schedule' => [
                    'Lunes, miércoles o viernes (tú eliges)',
                    'Horario: 4:00 p.m. a 7:00 p.m.',
                ],
                'duration' => '3 meses',
                'start' => null,
                'location' => 'Urb. Santa Rosa F-30, Nuevo Chimbote',
                'price' => 'S/ 120 mensual · Inversión total: S/ 300',
                'payment' => 'Mensualidad: S/ 120. Pago total: S/ 300.',
                'includes' => [
                    'Certificado incluido',
                    'Materiales incluidos',
                ],
                'availability_note' => 'La página indica cupos limitados; no se puede confirmar disponibilidad exacta desde el chat.',
                'enrollment_url' => self::ENROLLMENT_URL,
            ],
        ];
    }

    public static function context(): array
    {
        return [
            'business' => 'Capacitaciones Médicas Bahía',
            'city' => 'Chimbote y Nuevo Chimbote',
            'enrollment_url' => self::ENROLLMENT_URL,
            'whatsapp' => self::INFORMATION_PHONE,
            'course_count' => count(self::all()),
            'courses' => self::all(),
        ];
    }
}
