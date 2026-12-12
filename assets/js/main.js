document.addEventListener("DOMContentLoaded", () => {
	const body = document.body;
	const apiUrl = body.dataset.apiUrl || "backend/api.php";
	const csrfToken = body.dataset.csrf || "";

	// Menú responsivo
	const navToggle = document.getElementById("navToggle");
	const navMenu = document.getElementById("navMenu");
	if (navToggle && navMenu) {
		navToggle.addEventListener("click", () => {
			const expanded = navToggle.getAttribute("aria-expanded") === "true";
			navToggle.setAttribute("aria-expanded", String(!expanded));
			navMenu.classList.toggle("is-open");
		});
	}

	// Cerrar modales con botón o backdrop
	document.querySelectorAll("[data-close-modal]").forEach(btn => {
		btn.addEventListener("click", () => {
			const modalId = btn.dataset.closeModal;
			const modal = document.getElementById(modalId);
			if (modal) modal.classList.remove("is-open");
		});
	});

	document.querySelectorAll(".modal-backdrop").forEach(backdrop => {
		backdrop.addEventListener("click", e => {
			if (e.target === backdrop) {
				backdrop.classList.remove("is-open");
			}
		});
	});

	// Búsqueda rápida de pacientes (RF-01)
	const searchInput = document.getElementById("buscarPacienteInput");
	const searchResults = document.getElementById("resultadosBusquedaPaciente");
	if (searchInput && searchResults) {
		let timer = null;
		searchInput.addEventListener("input", () => {
			clearTimeout(timer);
			const q = searchInput.value.trim();
			if (q.length < 2) {
				searchResults.innerHTML = "";
				return;
			}
			timer = setTimeout(async () => {
				try {
					const res = await fetch(
						`${apiUrl}?action=buscar_paciente&q=${encodeURIComponent(q)}`,
					);
					const data = await res.json();
					if (!data.ok || !data.pacientes.length) {
						searchResults.innerHTML =
							'<p class="alert alert-warning">No se encontraron pacientes coincidentes.</p>';
						return;
					}
					searchResults.innerHTML = `
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>CURP</th>
                                        <th>Nombre</th>
                                        <th>Edad</th>
                                        <th>Teléfono</th>
                                        <th>Último Folio</th>
                                        <th>Acción</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${data.pacientes
																			.map(
																				p => `
                                        <tr>
                                            <td>${escapeHtml(p.curp)}</td>
                                            <td><strong>${escapeHtml(p.nombre_completo)}</strong></td>
                                            <td>${escapeHtml(String(p.edad))} años</td>
                                            <td>${escapeHtml(p.telefono)}</td>
                                            <td>${escapeHtml(p.ultimo_folio || "Sin ficha")}</td>
                                            <td>
                                                <button type="button" class="btn btn-secondary btn-sm btn-seleccionar-paciente"
                                                    data-id="${p.id}"
                                                    data-curp="${escapeHtml(p.curp)}"
                                                    data-nombre="${escapeHtml(p.nombre_completo)}"
                                                    data-edad="${escapeHtml(String(p.edad))}"
                                                    data-telefono="${escapeHtml(p.telefono)}">
                                                    Seleccionar para ficha
                                                </button>
                                            </td>
                                        </tr>
                                    `,
																			)
																			.join("")}
                                </tbody>
                            </table>
                        </div>
                    `;
					document
						.querySelectorAll(".btn-seleccionar-paciente")
						.forEach(btn => {
							btn.addEventListener("click", () => {
								const pidSelect = document.getElementById("fichaPacienteId");
								const curpInput = document.getElementById("fichaCurp");
								const nombreInput = document.getElementById("fichaNombre");
								if (pidSelect) pidSelect.value = btn.dataset.id;
								if (curpInput) curpInput.value = btn.dataset.curp;
								if (nombreInput) nombreInput.value = btn.dataset.nombre;
								btn.scrollIntoView({ behavior: "smooth", block: "center" });
							});
						});
				} catch (err) {
					searchResults.innerHTML =
						'<p class="alert alert-error">Error al consultar pacientes.</p>';
				}
			}, 250);
		});
	}

	// Cola priorizada en vivo (RF-03)
	const colaContainer = document.getElementById("colaPriorizadaBody");
	if (colaContainer) {
		const mode = colaContainer.dataset.mode || "recepcion";
		const cargarCola = async () => {
			try {
				const res = await fetch(`${apiUrl}?action=cola_priorizada`);
				const data = await res.json();
				if (!data.ok) return;
				if (!data.cola.length) {
					colaContainer.innerHTML =
						'<tr><td colspan="6">No hay pacientes en espera o atención en este momento.</td></tr>';
					return;
				}
				colaContainer.innerHTML = data.cola
					.map(item => {
						const alertaHtml =
							Number(item.pendientes_count) > 0
								? `<span class="badge badge-warning" title="Sesiones pendientes">⚠ ${item.pendientes_count} pendiente(s)</span>`
								: '<span class="badge badge-success">Al día</span>';

						let accionesHtml = "";
						if (mode === "recepcion") {
							accionesHtml = `
                            <button type="button" class="btn btn-primary btn-sm btn-turno-estado" data-id="${item.id}" data-estado="en_atencion">Llamar</button>
                            <button type="button" class="btn btn-secondary btn-sm btn-turno-estado" data-id="${item.id}" data-estado="ausente">Ausente</button>
                        `;
						} else if (mode === "odontologo") {
							accionesHtml = `
                            <button type="button" class="btn btn-primary btn-sm btn-atender-paciente"
                                data-turno-id="${item.id}"
                                data-paciente-id="${item.paciente_id}"
                                data-folio="${escapeHtml(item.folio)}"
                                data-nombre="${escapeHtml(item.nombre_completo)}"
                                data-alergias="${escapeHtml(item.alergias || "Ninguna reportada")}">
                                Abrir Expediente
                            </button>
                        `;
						}

						return `
                        <tr>
                            <td><strong>${escapeHtml(item.folio)}</strong><br><small>${escapeHtml(item.hora_llegada.slice(11, 16))}</small></td>
                            <td>
                                <strong>${escapeHtml(item.nombre_completo)}</strong><br>
                                <small>CURP: ${escapeHtml(item.curp)} · ${escapeHtml(String(item.edad))} años</small>
                                ${item.es_campana ? `<br><span class="badge badge-seguimiento">Campaña: ${escapeHtml(item.nombre_campana || "")}</span>` : ""}
                            </td>
                            <td><span class="badge badge-${escapeHtml(item.tipo_prioridad)}">${formatPrioridad(item.tipo_prioridad)}</span></td>
                            <td>${escapeHtml(item.consultorio)}<br><small>${escapeHtml(item.motivo_llegada)}</small></td>
                            <td>${alertaHtml} <span class="badge badge-warning">${escapeHtml(item.estado)}</span></td>
                            <td>${accionesHtml}</td>
                        </tr>
                    `;
					})
					.join("");

				bindColaEventos(apiUrl, csrfToken, cargarCola);
			} catch (e) {
				console.error(e);
			}
		};

		cargarCola();
		setInterval(cargarCola, 10000);
	}

	// Pantalla pública de sala de espera (RF-04)
	const tvGrid = document.getElementById("pantallaTurnosGrid");
	if (tvGrid) {
		const actualizarPantalla = async () => {
			try {
				const res = await fetch(`${apiUrl}?action=pantalla_turnos`);
				const data = await res.json();
				if (!data.ok) return;
				if (!data.turnos.length) {
					tvGrid.innerHTML =
						'<div class="tv-empty">Sin folios activos en este momento.</div>';
					return;
				}
				tvGrid.innerHTML = data.turnos
					.map(t => {
						const enAtencion = t.estado === "en_atencion";
						return `
                        <div class="tv-card ${enAtencion ? "tv-card--active" : "tv-card--waiting"}">
                            <div class="tv-folio">${escapeHtml(t.folio)}</div>
                            <div class="tv-room">${escapeHtml(t.consultorio)}</div>
                            <div class="tv-status">${enAtencion ? "EN ATENCIÓN" : "EN ESPERA"}</div>
                        </div>
                    `;
					})
					.join("");
			} catch (e) {
				console.error(e);
			}
		};
		actualizarPantalla();
		setInterval(actualizarPantalla, 5000);
	}

	// Plantillas rápidas de procedimientos en Odontología (RF-06)
	const templateSelect = document.getElementById("plantillaProcedimiento");
	if (templateSelect) {
		const plantillas = {
			limpieza: {
				procedimiento: "Limpieza dental (profilaxis y remoción de sarro)",
				diagnostico:
					"Placa dentobacteriana y cálculo supragingival sin compromiso pulpar.",
				observaciones:
					"Se instruye técnica de cepillado e higiene interdental. Evitar alimentos pigmentados 24 hrs.",
			},
			exodoncia: {
				procedimiento: "Exodoncia simple bajo anestesia local",
				diagnostico:
					"Órgano dentario con pronóstico desfavorable / indicación de extracción.",
				observaciones:
					"Morder gasa 45 minutos, no escupir ni enjuagar en 24 hrs, aplicar frío local si hay inflamación.",
			},
			obturacion: {
				procedimiento: "Obturación con resina fotopolimerizable",
				diagnostico:
					"Caries dental circunscrita a esmalte/dentina sin exposición pulpar.",
				observaciones:
					"Se verifica oclusión y punto de contacto. Acudir a revisión si persiste sensibilidad.",
			},
			diagnostico: {
				procedimiento: "Diagnóstico odontológico y plan de tratamiento",
				diagnostico: "Evaluación clínica integral de tejidos duros y blandos.",
				observaciones:
					"Plan de tratamiento registrado en el expediente clínico electrónico.",
			},
		};

		templateSelect.addEventListener("change", () => {
			const p = plantillas[templateSelect.value];
			if (!p) return;
			const procInput = document.getElementById("procedimientoRealizado");
			const diagInput = document.getElementById("diagnosticoTexto");
			const obsInput = document.getElementById("observacionesTexto");
			if (procInput) procInput.value = p.procedimiento;
			if (diagInput) diagInput.value = p.diagnostico;
			if (obsInput) obsInput.value = p.observaciones;
		});
	}

	// Validar comprobantes en Caja General
	document.querySelectorAll(".btn-validar-caja").forEach(btn => {
		btn.addEventListener("click", async () => {
			const id = btn.dataset.id;
			const formData = new URLSearchParams();
			formData.append("action", "validar_comprobante");
			formData.append("comprobante_id", id);
			formData.append("csrf_token", csrfToken);

			const res = await fetch(apiUrl, { method: "POST", body: formData });
			const data = await res.json();
			if (data.ok) {
				window.location.reload();
			} else {
				alert(data.error || "No se pudo validar el comprobante.");
			}
		});
	});
});

function bindColaEventos(apiUrl, csrfToken, onSuccess) {
	document.querySelectorAll(".btn-turno-estado").forEach(btn => {
		btn.addEventListener("click", async () => {
			const formData = new URLSearchParams();
			formData.append("action", "actualizar_turno");
			formData.append("turno_id", btn.dataset.id);
			formData.append("estado", btn.dataset.estado);
			formData.append("csrf_token", csrfToken);

			const res = await fetch(apiUrl, { method: "POST", body: formData });
			const data = await res.json();
			if (data.ok && typeof onSuccess === "function") {
				onSuccess();
			}
		});
	});

	document.querySelectorAll(".btn-atender-paciente").forEach(btn => {
		btn.addEventListener("click", async () => {
			const turnoId = btn.dataset.turnoId;
			const pacienteId = btn.dataset.pacienteId;
			const folio = btn.dataset.folio;
			const nombre = btn.dataset.nombre;
			const alergias = btn.dataset.alergias;

			// Marcar turno como en_atencion
			const fd = new URLSearchParams();
			fd.append("action", "actualizar_turno");
			fd.append("turno_id", turnoId);
			fd.append("estado", "en_atencion");
			fd.append("csrf_token", csrfToken);
			await fetch(apiUrl, { method: "POST", body: fd });

			const modal = document.getElementById("modalConsulta");
			if (!modal) return;

			document.getElementById("consultaTurnoId").value = turnoId;
			document.getElementById("consultaPacienteId").value = pacienteId;
			document.getElementById("consultaPacienteTitulo").textContent =
				`${nombre} (${folio})`;
			document.getElementById("consultaAlergias").textContent =
				`Alergias: ${alergias}`;

			const alertaBox = document.getElementById("alertaSeguimientoPendiente");
			const histBody = document.getElementById("historialClinicoLista");
			alertaBox.style.display = "none";
			histBody.innerHTML = "Cargando historial...";

			const res = await fetch(
				`${apiUrl}?action=historial_paciente&paciente_id=${encodeURIComponent(pacienteId)}`,
			);
			const data = await res.json();

			if (data.ok) {
				if (data.tiene_pendientes) {
					alertaBox.style.display = "block";
					alertaBox.innerHTML = `<strong>Alerta de seguimiento clínico (RF-07):</strong> El paciente tiene ${data.pendientes.length} tratamiento(s) con sesión pendiente.`;
				}
				if (!data.historial.length) {
					histBody.innerHTML =
						'<p class="page-description">Sin atenciones previas registradas en el ECE.</p>';
				} else {
					histBody.innerHTML = data.historial
						.map(
							h => `
                        <div class="alert ${h.estado_tratamiento === "pendiente_sesion" ? "alert-warning" : "alert-success"}">
                            <strong>${escapeHtml(h.creado_en.slice(0, 10))}</strong> — ${escapeHtml(h.procedimiento_realizado)}
                            <span class="badge badge-warning">${escapeHtml(h.estado_tratamiento)}</span><br>
                            <small>Diagnóstico: ${escapeHtml(h.diagnostico)} · Pieza: ${escapeHtml(h.pieza_dental)}</small>
                        </div>
                    `,
						)
						.join("");
				}
			}

			modal.classList.add("is-open");
			if (typeof onSuccess === "function") onSuccess();
		});
	});
}

function formatPrioridad(tipo) {
	if (tipo === "seguimiento") return "Seguimiento";
	if (tipo === "urgencia") return "Urgencia";
	return "Primera vez";
}

function escapeHtml(str) {
	return String(str)
		.replace(/&/g, "&amp;")
		.replace(/</g, "&lt;")
		.replace(/>/g, "&gt;")
		.replace(/"/g, "&quot;")
		.replace(/'/g, "&#039;");
}
