(() => {
    'use strict';
    // document.modelContext is current; navigator.modelContext supports older implementations.
    const modelContext = document.modelContext || navigator.modelContext;
    if (!modelContext || typeof modelContext.registerTool !== 'function') return;

    const tools = [
        ['get_organization', 'Consulta qué es Salvación M, su cobertura y sus límites de orientación.', ['organization', 'limitations']],
        ['list_services', 'Consulta las áreas de orientación jurídica inicial en salud que ofrece Salvación M.', ['services', 'limitations']],
        ['get_contact_and_process', 'Consulta canales públicos de contacto, pasos de orientación y páginas de privacidad. No registra solicitudes.', ['contact', 'process', 'pages', 'limitations']]
    ];
    let infoPromise;
    function publicInfo() {
        if (!infoPromise) {
            infoPromise = fetch(new URL('./agent-info.json', document.baseURI), {
                credentials: 'omit', headers: { Accept: 'application/json' }
            }).then(response => {
                if (!response.ok) throw new Error('Información no disponible');
                return response.json();
            }).catch(error => { infoPromise = undefined; throw error; });
        }
        return infoPromise;
    }

    // Register every tool independently, including in browsers returning void rather than Promise.
    const registrations = tools.map(async ([name, description, keys]) => {
        try {
            await modelContext.registerTool({
                name,
                description,
                inputSchema: { type: 'object', properties: {}, additionalProperties: false },
                annotations: { readOnlyHint: true },
                async execute(input = {}) {
                    if (!input || typeof input !== 'object' || Array.isArray(input) || Object.keys(input).length) {
                        return { error: 'Esta herramienta no recibe parámetros ni datos personales.' };
                    }
                    try {
                        const info = await publicInfo();
                        return Object.fromEntries(keys.map(key => [key, info[key]]));
                    } catch {
                        return { error: 'No fue posible consultar la información pública. Visita https://salvacionm.site/' };
                    }
                }
            });
        } catch (error) {
            console.warn('WebMCP: no se pudo registrar ' + name, error);
        }
    });
    document.modelContext?.waitForToolsUntil?.(Promise.all(registrations));
})();
