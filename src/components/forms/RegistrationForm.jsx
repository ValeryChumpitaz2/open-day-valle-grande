
import { useEffect, useState } from 'react';

import {
    UserRound,
    GraduationCap,
    MapPin,
    Send,
    CheckCircle2,
    AlertCircle,
    LoaderCircle,
    CalendarDays,
    ArrowLeft,
    ArrowRight,
    Check
} from 'lucide-react';

import './RegistrationForm.css';
import API_URL from '../../config/api';

const UBIGEO_API = 'https://jmc-software-x.github.io/public-ubigeo-pe/data';

const INITIAL_FORM = {
    nombres: '',
    apellidos: '',
    tipoVisitante: '',
    celular: '',
    correo: '',
    colegio: '',
    grado: '',
    departamento: '',
    provincia: '',
    distrito: '',
    asistentes: ''
};

const INITIAL_UBICACION = {
    departamentoId: '',
    provinciaId: '',
    distritoId: ''
};

const validarNombre = (valor) =>
    /^[\p{L}\s'-]+$/u.test(valor.trim()) &&
    valor.trim().length >= 2;

function RegistrationForm() {
    const [paso, setPaso] = useState(1);

    const [formData, setFormData] = useState(INITIAL_FORM);
    const [errores, setErrores] = useState({});
    const [touched, setTouched] = useState({});

    const [departamentos, setDepartamentos] = useState([]);
    const [provincias, setProvincias] = useState([]);
    const [distritos, setDistritos] = useState([]);

    const [ubicacion, setUbicacion] = useState(INITIAL_UBICACION);

    const [cargandoUbigeo, setCargandoUbigeo] = useState(true);
    const [cargando, setCargando] = useState(false);
    const [errorUbigeo, setErrorUbigeo] = useState('');

    const [mensaje, setMensaje] = useState({
        tipo: '',
        texto: ''
    });

    const esEstudiante = formData.tipoVisitante === 'Estudiante';

    // ==================================================
    // CARGAR DEPARTAMENTOS
    // ==================================================

    useEffect(() => {
        const cargarDepartamentos = async () => {
            try {
                setCargandoUbigeo(true);
                setErrorUbigeo('');

                const respuesta = await fetch(`${UBIGEO_API}/hierarchy.json`);

                if (!respuesta.ok) {
                    throw new Error(`HTTP ${respuesta.status}`);
                }

                const datos = await respuesta.json();

                if (!Array.isArray(datos)) {
                    throw new Error('Catálogo de departamentos inválido.');
                }

                setDepartamentos(datos);
            } catch (error) {
                console.error('Error cargando Ubigeo:', error);
                setErrorUbigeo(
                    'No se pudieron cargar las ubicaciones. Recarga la página.'
                );
            } finally {
                setCargandoUbigeo(false);
            }
        };

        cargarDepartamentos();
    }, []);

    // ==================================================
    // VALIDAR DATOS PERSONALES
    // ==================================================

    const validarPasoUno = () => {
        const nuevosErrores = {};

        if (!validarNombre(formData.nombres)) {
            nuevosErrores.nombres = 'Ingresa tus nombres correctamente.';
        }

        if (!validarNombre(formData.apellidos)) {
            nuevosErrores.apellidos = 'Ingresa tus apellidos correctamente.';
        }

        if (!formData.tipoVisitante) {
            nuevosErrores.tipoVisitante = 'Selecciona quién realiza el registro.';
        }

        if (!/^9\d{8}$/.test(formData.celular)) {
            nuevosErrores.celular = 'Ingresa un celular válido de 9 dígitos.';
        }

        if (
            formData.correo.trim() &&
            !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(formData.correo.trim())
        ) {
            nuevosErrores.correo = 'Ingresa un correo electrónico válido.';
        }

        if (esEstudiante) {
            if (formData.colegio.trim().length < 2) {
                nuevosErrores.colegio = 'Ingresa el nombre de tu colegio.';
            }

            if (!formData.grado) {
                nuevosErrores.grado = 'Selecciona tu grado.';
            }
        }

        return nuevosErrores;
    };

    // ==================================================
    // VALIDAR PROCEDENCIA Y ASISTENCIA
    // ==================================================

    const validarPasoDos = () => {
        const nuevosErrores = {};

        if (!formData.departamento) {
            nuevosErrores.departamento = 'Selecciona un departamento.';
        }

        if (!formData.provincia) {
            nuevosErrores.provincia = 'Selecciona una provincia.';
        }

        if (!formData.distrito) {
            nuevosErrores.distrito = 'Selecciona un distrito.';
        }

        if (!formData.asistentes) {
            nuevosErrores.asistentes = 'Selecciona cuántas personas asistirán.';
        }

        return nuevosErrores;
    };

    // ==================================================
    // ACTUALIZAR CAMPOS
    // ==================================================

    const handleChange = (e) => {
        const { name } = e.target;
        let { value } = e.target;

        if (name === 'celular') {
            value = value.replace(/\D/g, '').slice(0, 9);
        }

        setFormData((prev) => {
            const actualizado = {
                ...prev,
                [name]: value
            };

            if (name === 'tipoVisitante' && value !== 'Estudiante') {
                actualizado.colegio = '';
                actualizado.grado = '';
            }

            return actualizado;
        });

        setMensaje({ tipo: '', texto: '' });

        if (touched[name]) {
            setErrores((prev) => ({
                ...prev,
                [name]: ''
            }));
        }
    };

    // ==================================================
    // DEPARTAMENTO
    // ==================================================

    const handleDepartamento = async (e) => {
        const id = e.target.value;

        const seleccionado = departamentos.find(
            (item) => String(item.id) === id
        );

        setUbicacion({
            departamentoId: id,
            provinciaId: '',
            distritoId: ''
        });

        setProvincias([]);
        setDistritos([]);

        setFormData((prev) => ({
            ...prev,
            departamento: seleccionado?.name || '',
            provincia: '',
            distrito: ''
        }));

        setErrores((prev) => ({
            ...prev,
            departamento: '',
            provincia: '',
            distrito: ''
        }));

        setMensaje({ tipo: '', texto: '' });

        if (!id) return;

        try {
            setCargandoUbigeo(true);
            setErrorUbigeo('');

            const respuesta = await fetch(
                `${UBIGEO_API}/departments/${id}.json`
            );

            if (!respuesta.ok) {
                throw new Error(`HTTP ${respuesta.status}`);
            }

            const datos = await respuesta.json();

            if (!Array.isArray(datos.provinces)) {
                throw new Error('Provincias no disponibles.');
            }

            setProvincias(datos.provinces);
        } catch (error) {
            console.error('Error cargando provincias:', error);
            setErrorUbigeo('No se pudieron cargar las provincias.');
        } finally {
            setCargandoUbigeo(false);
        }
    };

    // ==================================================
    // PROVINCIA
    // ==================================================

    const handleProvincia = async (e) => {
        const id = e.target.value;

        const seleccionada = provincias.find(
            (item) => String(item.id) === id
        );

        setUbicacion((prev) => ({
            ...prev,
            provinciaId: id,
            distritoId: ''
        }));

        setDistritos([]);

        setFormData((prev) => ({
            ...prev,
            provincia: seleccionada?.name || '',
            distrito: ''
        }));

        setErrores((prev) => ({
            ...prev,
            provincia: '',
            distrito: ''
        }));

        setMensaje({ tipo: '', texto: '' });

        if (!id) return;

        try {
            setCargandoUbigeo(true);
            setErrorUbigeo('');

            const respuesta = await fetch(
                `${UBIGEO_API}/provinces/${id}.json`
            );

            if (!respuesta.ok) {
                throw new Error(`HTTP ${respuesta.status}`);
            }

            const datos = await respuesta.json();

            if (!Array.isArray(datos.districts)) {
                throw new Error('Distritos no disponibles.');
            }

            setDistritos(datos.districts);
        } catch (error) {
            console.error('Error cargando distritos:', error);
            setErrorUbigeo('No se pudieron cargar los distritos.');
        } finally {
            setCargandoUbigeo(false);
        }
    };

    // ==================================================
    // DISTRITO
    // ==================================================

    const handleDistrito = (e) => {
        const id = e.target.value;

        const seleccionado = distritos.find(
            (item) => String(item.id) === id
        );

        setUbicacion((prev) => ({
            ...prev,
            distritoId: id
        }));

        setFormData((prev) => ({
            ...prev,
            distrito: seleccionado?.name || ''
        }));

        setErrores((prev) => ({
            ...prev,
            distrito: ''
        }));

        setMensaje({ tipo: '', texto: '' });
    };

    // ==================================================
    // VALIDAR CAMPO AL SALIR
    // ==================================================

    const handleBlur = (e) => {
        const { name } = e.target;

        setTouched((prev) => ({
            ...prev,
            [name]: true
        }));

        const erroresActuales = paso === 1
            ? validarPasoUno()
            : validarPasoDos();

        setErrores((prev) => ({
            ...prev,
            [name]: erroresActuales[name] || ''
        }));
    };

    // ==================================================
    // AVANZAR AL SEGUNDO PASO
    // ==================================================

    const continuar = () => {
        const nuevosErrores = validarPasoUno();

        setErrores((prev) => ({
            ...prev,
            ...nuevosErrores
        }));

        const camposPasoUno = [
            'nombres',
            'apellidos',
            'tipoVisitante',
            'celular',
            'correo',
            ...(esEstudiante ? ['colegio', 'grado'] : [])
        ];

        setTouched((prev) => ({
            ...prev,
            ...Object.fromEntries(camposPasoUno.map((campo) => [campo, true]))
        }));

        if (Object.keys(nuevosErrores).length > 0) {
            setMensaje({
                tipo: 'error',
                texto: 'Revisa tus datos personales antes de continuar.'
            });
            return;
        }

        setMensaje({ tipo: '', texto: '' });
        setPaso(2);
    };

    // ==================================================
    // REGRESAR AL PRIMER PASO
    // ==================================================

    const regresar = () => {
        setMensaje({ tipo: '', texto: '' });
        setPaso(1);
    };

    // ==================================================
    // REINICIAR FORMULARIO
    // ==================================================

    const reiniciarFormulario = () => {
        setPaso(1);
        setFormData({ ...INITIAL_FORM });
        setErrores({});
        setTouched({});
        setProvincias([]);
        setDistritos([]);
        setUbicacion({ ...INITIAL_UBICACION });
        setMensaje({ tipo: '', texto: '' });
    };

    // ==================================================
    // ENVIAR INSCRIPCIÓN
    // ==================================================

    const handleSubmit = async (e) => {
        e.preventDefault();

        if (cargando || cargandoUbigeo) return;

        const nuevosErrores = validarPasoDos();

        setErrores((prev) => ({
            ...prev,
            ...nuevosErrores
        }));

        setTouched((prev) => ({
            ...prev,
            departamento: true,
            provincia: true,
            distrito: true,
            asistentes: true
        }));

        if (Object.keys(nuevosErrores).length > 0) {
            setMensaje({
                tipo: 'error',
                texto: 'Revisa los datos de procedencia y asistencia.'
            });
            return;
        }

        setCargando(true);
        setMensaje({ tipo: '', texto: '' });

        try {
            const respuesta = await fetch(
                `${API_URL}/inscripciones.php`,
                {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json'
                    },
                    body: JSON.stringify({
                        ...formData,
                        nombres: formData.nombres.trim(),
                        apellidos: formData.apellidos.trim(),
                        correo: formData.correo.trim(),
                        colegio: formData.colegio.trim()
                    })
                }
            );

            const textoRespuesta = await respuesta.text();

            let resultado;

            try {
                resultado = JSON.parse(textoRespuesta);
            } catch {
                console.error(
                    'Respuesta inesperada del servidor:',
                    textoRespuesta
                );

                throw new Error(
                    'El servidor devolvió una respuesta inesperada. Revisa los registros del backend.'
                );
            }

            if (!respuesta.ok || !resultado.success) {
                throw new Error(
                    resultado.message || 'No se pudo registrar la inscripción.'
                );
            }

            setMensaje({
                tipo: 'success',
                texto: '¡Tu inscripción se registró correctamente! Te esperamos en Valle Grande.'
            });

            setFormData({ ...INITIAL_FORM });
            setErrores({});
            setTouched({});
            setProvincias([]);
            setDistritos([]);
            setUbicacion({ ...INITIAL_UBICACION });
            setPaso(1);
        } catch (error) {
            console.error('Error de inscripción:', error);

            setMensaje({
                tipo: 'error',
                texto: error.message === 'Failed to fetch'
                    ? 'No se pudo conectar con el servidor. Inténtalo nuevamente.'
                    : error.message
            });
        } finally {
            setCargando(false);
        }
    };

    // ==================================================
    // ERRORES VISIBLES
    // ==================================================

    const errorVisible = (campo) =>
        Boolean(touched[campo] && errores[campo]);

    const claseCampo = (campo) =>
        `registration-control ${errorVisible(campo) ? 'invalid' : ''}`;

    // ==================================================
    // INTERFAZ
    // ==================================================

    return (
        <section className="registration-section" id="inscripcion">

            <div className="registration-layout">

                {/* PANEL VISUAL */}

                <aside className="registration-visual">

                    <img
                        src="/images/open-day-inscripcion.png"
                        alt="Afiche oficial del Open Day Valle Grande"
                        className="registration-visual-image"
                    />

                    <div className="registration-visual-shade"></div>

                    <div className="registration-visual-content">

                        <span className="registration-eyebrow">
                            <CalendarDays size={14} />
                            OPEN DAY 2026
                        </span>

                        <h2>
                            Descubre.
                            <br />
                            Explora.
                            <br />
                            Construye tu futuro.
                        </h2>

                        <p>
                            Conoce nuestras carreras, descubre el campus
                            y vive una experiencia que puede cambiar tu futuro.
                        </p>

                        <div className="registration-visual-footer">
                            <span></span>
                            <small>VALLE GRANDE</small>
                        </div>

                    </div>

                </aside>

                {/* TARJETA DE INSCRIPCIÓN */}

                <div className="registration-content">

                    <header className="registration-header">

                        <span className="registration-kicker">
                            RESERVA TU PARTICIPACIÓN
                        </span>

                        <h2>¡Inscríbete al Open Day!</h2>

                        <p>
                            Completa los siguientes pasos para reservar tu visita.
                        </p>

                    </header>

                    {/* INDICADOR DE PROGRESO */}

                    <div className="registration-progress">

                        <div className={`registration-progress-step ${paso >= 1 ? 'active' : ''}`}>
                            <span className="registration-progress-number">
                                {paso > 1 ? <Check size={15} /> : '01'}
                            </span>

                            <div>
                                <strong>Datos personales</strong>
                                <small>Información del visitante</small>
                            </div>
                        </div>

                        <div className="registration-progress-line">
                            <span className={paso === 2 ? 'completed' : ''}></span>
                        </div>

                        <div className={`registration-progress-step ${paso === 2 ? 'active' : ''}`}>
                            <span className="registration-progress-number">02</span>

                            <div>
                                <strong>Visita</strong>
                                <small>Procedencia y asistencia</small>
                            </div>
                        </div>

                    </div>

                    <form onSubmit={handleSubmit} noValidate>

                        {/* =================================
                            PASO 1: DATOS PERSONALES
                        ================================= */}

                        {paso === 1 && (
                            <div className="registration-step-content">

                                <div className="registration-section-title">
                                    <span className="registration-section-icon">
                                        <UserRound size={18} />
                                    </span>
                                    <div>
                                        <h3>Datos del visitante</h3>
                                        <p>Cuéntanos quién nos visitará.</p>
                                    </div>
                                </div>

                                <div className="registration-grid">

                                    <div className="registration-field">
                                        <label htmlFor="nombres">Nombres *</label>
                                        <input
                                            id="nombres"
                                            name="nombres"
                                            type="text"
                                            className={claseCampo('nombres')}
                                            placeholder="Ingresa tus nombres"
                                            value={formData.nombres}
                                            onChange={handleChange}
                                            onBlur={handleBlur}
                                            autoComplete="given-name"
                                            maxLength={150}
                                        />
                                        {errorVisible('nombres') && (
                                            <small className="field-error">{errores.nombres}</small>
                                        )}
                                    </div>

                                    <div className="registration-field">
                                        <label htmlFor="apellidos">Apellidos *</label>
                                        <input
                                            id="apellidos"
                                            name="apellidos"
                                            type="text"
                                            className={claseCampo('apellidos')}
                                            placeholder="Ingresa tus apellidos"
                                            value={formData.apellidos}
                                            onChange={handleChange}
                                            onBlur={handleBlur}
                                            autoComplete="family-name"
                                            maxLength={150}
                                        />
                                        {errorVisible('apellidos') && (
                                            <small className="field-error">{errores.apellidos}</small>
                                        )}
                                    </div>

                                    <div className="registration-field registration-full">
                                        <label htmlFor="tipoVisitante">
                                            ¿Quién realiza el registro? *
                                        </label>
                                        <select
                                            id="tipoVisitante"
                                            name="tipoVisitante"
                                            className={claseCampo('tipoVisitante')}
                                            value={formData.tipoVisitante}
                                            onChange={handleChange}
                                            onBlur={handleBlur}
                                        >
                                            <option value="">Selecciona una opción</option>
                                            <option value="Estudiante">Estudiante</option>
                                            <option value="Padre o madre">Padre o madre</option>
                                            <option value="Tutor">Tutor</option>
                                            <option value="Otro familiar">Otro familiar</option>
                                        </select>
                                        {errorVisible('tipoVisitante') && (
                                            <small className="field-error">{errores.tipoVisitante}</small>
                                        )}
                                    </div>

                                    <div className="registration-field">
                                        <label htmlFor="celular">Celular / WhatsApp *</label>
                                        <input
                                            id="celular"
                                            name="celular"
                                            type="tel"
                                            inputMode="numeric"
                                            className={claseCampo('celular')}
                                            placeholder="987 654 321"
                                            value={formData.celular}
                                            onChange={handleChange}
                                            onBlur={handleBlur}
                                            autoComplete="tel"
                                            maxLength={9}
                                        />
                                        {errorVisible('celular') && (
                                            <small className="field-error">{errores.celular}</small>
                                        )}
                                    </div>

                                    <div className="registration-field">
                                        <label htmlFor="correo">
                                            Correo electrónico <span>(opcional)</span>
                                        </label>
                                        <input
                                            id="correo"
                                            name="correo"
                                            type="email"
                                            className={claseCampo('correo')}
                                            placeholder="ejemplo@correo.com"
                                            value={formData.correo}
                                            onChange={handleChange}
                                            onBlur={handleBlur}
                                            autoComplete="email"
                                            maxLength={150}
                                        />
                                        {errorVisible('correo') && (
                                            <small className="field-error">{errores.correo}</small>
                                        )}
                                    </div>

                                </div>

                                {/* INFORMACIÓN ACADÉMICA */}

                                {esEstudiante && (
                                    <div className="registration-academic">

                                        <div className="registration-section-title">
                                            <span className="registration-section-icon">
                                                <GraduationCap size={18} />
                                            </span>
                                            <div>
                                                <h3>Información académica</h3>
                                                <p>Datos de tu institución educativa.</p>
                                            </div>
                                        </div>

                                        <div className="registration-grid">

                                            <div className="registration-field">
                                                <label htmlFor="colegio">Nombre del colegio *</label>
                                                <input
                                                    id="colegio"
                                                    name="colegio"
                                                    type="text"
                                                    className={claseCampo('colegio')}
                                                    placeholder="Ingresa tu colegio"
                                                    value={formData.colegio}
                                                    onChange={handleChange}
                                                    onBlur={handleBlur}
                                                    maxLength={150}
                                                />
                                                {errorVisible('colegio') && (
                                                    <small className="field-error">{errores.colegio}</small>
                                                )}
                                            </div>

                                            <div className="registration-field">
                                                <label htmlFor="grado">Grado de estudios *</label>
                                                <select
                                                    id="grado"
                                                    name="grado"
                                                    className={claseCampo('grado')}
                                                    value={formData.grado}
                                                    onChange={handleChange}
                                                    onBlur={handleBlur}
                                                >
                                                    <option value="">Selecciona tu grado</option>
                                                    <option value="3.º de secundaria">3.º de secundaria</option>
                                                    <option value="4.º de secundaria">4.º de secundaria</option>
                                                    <option value="5.º de secundaria">5.º de secundaria</option>
                                                    <option value="Egresado">Egresado</option>
                                                </select>
                                                {errorVisible('grado') && (
                                                    <small className="field-error">{errores.grado}</small>
                                                )}
                                            </div>

                                        </div>
                                    </div>
                                )}

                                <div className="registration-step-footer">
                                    <span className="registration-required-note">
                                        * Campos obligatorios
                                    </span>

                                    <button
                                        type="button"
                                        className="registration-next"
                                        onClick={continuar}
                                    >
                                        Continuar
                                        <ArrowRight size={17} />
                                    </button>
                                </div>

                            </div>
                        )}

                        {/* =================================
                            PASO 2: PROCEDENCIA
                        ================================= */}

                        {paso === 2 && (
                            <div className="registration-step-content">

                                <div className="registration-section-title">
                                    <span className="registration-section-icon">
                                        <MapPin size={18} />
                                    </span>
                                    <div>
                                        <h3>Procedencia y asistencia</h3>
                                        <p>Indícanos desde dónde nos visitarás.</p>
                                    </div>
                                </div>

                                <div className="registration-grid">

                                    <div className="registration-field">
                                        <label htmlFor="departamento">Departamento *</label>
                                        <select
                                            id="departamento"
                                            name="departamento"
                                            className={claseCampo('departamento')}
                                            value={ubicacion.departamentoId}
                                            onChange={handleDepartamento}
                                            onBlur={handleBlur}
                                            disabled={cargandoUbigeo}
                                        >
                                            <option value="">
                                                {cargandoUbigeo ? 'Cargando...' : 'Selecciona un departamento'}
                                            </option>
                                            {departamentos.map((item) => (
                                                <option key={item.id} value={item.id}>
                                                    {item.name}
                                                </option>
                                            ))}
                                        </select>
                                        {errorVisible('departamento') && (
                                            <small className="field-error">{errores.departamento}</small>
                                        )}
                                    </div>

                                    <div className="registration-field">
                                        <label htmlFor="provincia">Provincia *</label>
                                        <select
                                            id="provincia"
                                            name="provincia"
                                            className={claseCampo('provincia')}
                                            value={ubicacion.provinciaId}
                                            onChange={handleProvincia}
                                            onBlur={handleBlur}
                                            disabled={!ubicacion.departamentoId || cargandoUbigeo}
                                        >
                                            <option value="">Selecciona una provincia</option>
                                            {provincias.map((item) => (
                                                <option key={item.id} value={item.id}>
                                                    {item.name}
                                                </option>
                                            ))}
                                        </select>
                                        {errorVisible('provincia') && (
                                            <small className="field-error">{errores.provincia}</small>
                                        )}
                                    </div>

                                    <div className="registration-field registration-full">
                                        <label htmlFor="distrito">Distrito *</label>
                                        <select
                                            id="distrito"
                                            name="distrito"
                                            className={claseCampo('distrito')}
                                            value={ubicacion.distritoId}
                                            onChange={handleDistrito}
                                            onBlur={handleBlur}
                                            disabled={!ubicacion.provinciaId || cargandoUbigeo}
                                        >
                                            <option value="">Selecciona un distrito</option>
                                            {distritos.map((item) => (
                                                <option key={item.id} value={item.id}>
                                                    {item.name}
                                                </option>
                                            ))}
                                        </select>
                                        {errorVisible('distrito') && (
                                            <small className="field-error">{errores.distrito}</small>
                                        )}
                                    </div>

                                    <div className="registration-field registration-full">
                                        <label htmlFor="asistentes">
                                            Personas que asistirán, incluyéndote *
                                        </label>
                                        <select
                                            id="asistentes"
                                            name="asistentes"
                                            className={claseCampo('asistentes')}
                                            value={formData.asistentes}
                                            onChange={handleChange}
                                            onBlur={handleBlur}
                                        >
                                            <option value="">Selecciona una opción</option>
                                            <option value="1">1 persona</option>
                                            <option value="2">2 personas</option>
                                            <option value="3">3 personas</option>
                                            <option value="4">4 personas</option>
                                            <option value="5">5 personas</option>
                                            <option value="5 o más">5 o más personas</option>
                                        </select>
                                        {errorVisible('asistentes') && (
                                            <small className="field-error">{errores.asistentes}</small>
                                        )}
                                    </div>

                                </div>

                                <div className="registration-visit-info">
                                    <CalendarDays size={19} />
                                    <div>
                                        <strong>¡Te esperamos en Valle Grande!</strong>
                                        <span>Open Day 2026 · 12 de diciembre · 09:00 a. m.</span>
                                    </div>
                                </div>

                                {errorUbigeo && (
                                    <div className="registration-ubigeo-error">
                                        <AlertCircle size={16} />
                                        {errorUbigeo}
                                    </div>
                                )}

                                <div className="registration-step-footer registration-step-footer-last">

                                    <button
                                        type="button"
                                        className="registration-back"
                                        onClick={regresar}
                                        disabled={cargando}
                                    >
                                        <ArrowLeft size={17} />
                                        Regresar
                                    </button>

                                    <button
                                        type="submit"
                                        className="registration-next registration-confirm"
                                        disabled={cargando || cargandoUbigeo}
                                    >
                                        {cargando ? (
                                            <>
                                                Registrando
                                                <LoaderCircle size={17} className="registration-spin" />
                                            </>
                                        ) : (
                                            <>
                                                Confirmar inscripción
                                                <Send size={16} />
                                            </>
                                        )}
                                    </button>

                                </div>

                            </div>
                        )}

                        {/* MENSAJES */}

                        {mensaje.texto && (
                            <div
                                className={`registration-message ${mensaje.tipo}`}
                                role="alert"
                            >
                                {mensaje.tipo === 'success'
                                    ? <CheckCircle2 size={18} />
                                    : <AlertCircle size={18} />
                                }
                                <span>{mensaje.texto}</span>

                                {mensaje.tipo === 'success' && (
                                    <button
                                        type="button"
                                        onClick={reiniciarFormulario}
                                        className="registration-restart"
                                    >
                                        Nueva inscripción
                                    </button>
                                )}
                            </div>
                        )}

                    </form>

                </div>

            </div>

        </section>
    );
}

export default RegistrationForm;
