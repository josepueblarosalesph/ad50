<div class="ad-panel">
    <x-slot:context>Administración</x-slot:context>
    <x-slot:status>Superadministrador</x-slot:status>
    <x-slot:nav><x-nav-admin activo="usuarios" /></x-slot:nav>

    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-[27px] font-extrabold">Usuarios</h1>
            <p class="mt-1.5 text-[14px] text-gray-500">
                {{ $totalUsuarios }} {{ $totalUsuarios === 1 ? 'cuenta registrada' : 'cuentas registradas' }} en la plataforma
                @if ($totalSinVerificar > 0)
                    · <button type="button" wire:click="$set('verificacion', 'pendientes')" class="font-semibold text-orange-600 underline decoration-orange-200 underline-offset-4">{{ $totalSinVerificar }} sin verificar</button>
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            {{-- El informe va sobre el padrón completo, no sobre lo filtrado en pantalla,
                 y nunca incluye las cuentas internas (admin y superadmin). --}}
            <flux:dropdown position="bottom" align="end">
                <button type="button" class="ad-btn-ghost ad-btn-sm" aria-label="Elegir qué informe descargar"
                        wire:loading.attr="disabled" wire:target="descargarInforme">
                    <flux:icon.arrow-down-tray class="size-4" wire:loading.remove wire:target="descargarInforme" />
                    <flux:icon.arrow-path class="size-4 animate-spin" wire:loading wire:target="descargarInforme" />
                    <span wire:loading.remove wire:target="descargarInforme">Descargar informe</span>
                    <span wire:loading wire:target="descargarInforme">Generando…</span>
                    <flux:icon.chevron-down class="size-4" wire:loading.remove wire:target="descargarInforme" />
                </button>

                <flux:menu>
                    <flux:menu.item wire:click="descargarInforme('todos')" icon="users">
                        Postulantes y empresas
                    </flux:menu.item>
                    <flux:menu.item wire:click="descargarInforme('postulante')" icon="user">
                        Solo postulantes
                    </flux:menu.item>
                    <flux:menu.item wire:click="descargarInforme('empresa')" icon="building-office-2">
                        Solo empresas
                    </flux:menu.item>
                </flux:menu>
            </flux:dropdown>

            {{-- A diferencia del informe, el CSV sí sale con los filtros aplicados. --}}
            <button type="button" wire:click="exportarCsv" class="ad-btn-ghost ad-btn-sm"
                    wire:loading.attr="disabled" wire:target="exportarCsv">
                <flux:icon.table-cells class="size-4" />
                <span wire:loading.remove wire:target="exportarCsv">Exportar lo filtrado (Excel)</span>
                <span wire:loading wire:target="exportarCsv">Exportando…</span>
            </button>

            <button type="button" wire:click="abrirCrearUsuario" class="ad-btn-primary ad-btn-sm">
                <flux:icon.user-plus class="size-4" />
                Crear usuario
            </button>
        </div>
    </div>

    @if (session('status'))
        <div class="ad-card mb-5 border-l-4 border-l-match p-4 text-[14px] font-semibold text-ink">
            {{ session('status') }}
        </div>
    @endif

    <section class="ad-card mb-5 p-4">
        <div class="grid gap-3 sm:grid-cols-5 [&>*]:min-w-0">
            <flux:input wire:model.live.debounce.300ms="buscar" label="Buscar" placeholder="Nombre o correo" icon="magnifying-glass" />

            <x-campo-select id="filtro-rol" label="Tipo de usuario" wire:model.live="rol">
                <option value="todos">Todos</option>
                @foreach (\App\Models\User::ROLES as $clave => $etiqueta)
                    <option value="{{ $clave }}">{{ $etiqueta }} ({{ $conteoPorRol[$clave] ?? 0 }})</option>
                @endforeach
            </x-campo-select>

            <x-campo-select id="filtro-verificacion" label="Correo" wire:model.live="verificacion">
                <option value="todos">Todos</option>
                <option value="verificados">Verificados</option>
                <option value="pendientes">Sin verificar</option>
            </x-campo-select>

            {{-- La región solo la tiene la ficha del postulante: elegir una deja fuera
                 a las empresas y al equipo interno. --}}
            <x-campo-select id="filtro-region" label="Región del postulante" wire:model.live="region">
                <option value="todos">Todas</option>
                @foreach (\App\Support\CatalogosProfesionales::regiones() as $nombreRegion)
                    <option value="{{ $nombreRegion }}">{{ $nombreRegion }} ({{ $conteoPorRegion[$nombreRegion] ?? 0 }})</option>
                @endforeach
            </x-campo-select>

            <x-campo-select id="filtro-comunidad" label="Comunidad AD+50" wire:model.live="comunidad">
                <option value="todos">Todos</option>
                <option value="si">Aceptan correos ({{ $totalComunidad }})</option>
                <option value="no">No aceptan</option>
            </x-campo-select>
        </div>

        @if ($hayFiltros)
            <div class="mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-3">
                <p class="text-[13px] text-gray-500">Mostrando <b class="text-ink">{{ $usuarios->total() }}</b> de {{ $totalUsuarios }} cuentas.</p>
                <button type="button" wire:click="limpiarFiltros" class="ad-btn-ghost ad-btn-sm">Limpiar filtros</button>
            </div>
        @endif
    </section>

    <section class="ad-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-[14px]">
                <thead>
                    <tr class="ad-thead-row">
                        @foreach ([
                            'name' => 'Usuario',
                            'role' => 'Tipo de usuario',
                        ] as $campo => $etiqueta)
                            <x-th-ordenable :campo="$campo" :orden="$orden" :direccion="$direccion">{{ $etiqueta }}</x-th-ordenable>
                        @endforeach
                        <th class="p-4">Ficha asociada</th>
                        <th class="p-4">Región</th>
                        <th class="p-4">Correo</th>
                        <th class="p-4">Comunidad</th>
                        <x-th-ordenable campo="created_at" :orden="$orden" :direccion="$direccion">Registro</x-th-ordenable>
                        <th class="p-4 text-right">Acciones</th>
                    </tr>
                </thead>
                {{-- Datos personales: fuera de las grabaciones de Clarity (ver partials/clarity). --}}
                    <tbody data-clarity-mask="true">
                    @forelse ($usuarios as $usuario)
                        <tr wire:key="usuario-{{ $usuario->id }}" class="border-b border-line last:border-0">
                            <td class="p-4">
                                <b class="block text-ink">{{ $usuario->name }}</b>
                                <a href="mailto:{{ $usuario->email }}" class="text-[13px] text-gray-500 underline decoration-orange-200 underline-offset-4 hover:text-orange-600">
                                    {{ $usuario->email }}
                                </a>
                            </td>
                            <td class="p-4">
                                <span @class([
                                    'ad-chip ad-chip-sm',
                                    'ad-chip-orange' => $usuario->esSuperadmin(),
                                    'ad-chip-gray' => ! $usuario->esSuperadmin(),
                                ])>{{ $usuario->role === 'admin' && ($usuario->empresa ?? $usuario->empresaMembresia) ? 'Administrador + Empresa' : $usuario->rolLabel() }}</span>
                                @if ($usuario->id === auth()->id())
                                    <span class="mt-1 block text-[12px] text-gray-400">Tu cuenta</span>
                                @endif
                            </td>
                            <td class="p-4 text-gray-600">
                                @if ($usuario->postulante)
                                    Postulante
                                @elseif ($empresaDeUsuario = $usuario->empresa ?? $usuario->empresaMembresia)
                                    <span class="truncate">{{ $empresaDeUsuario->razon_social }}</span>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="p-4 text-gray-600">
                                @if (filled($usuario->postulante?->ciudad))
                                    {{ $usuario->postulante->ciudad }}
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="p-4">
                                <span @class(['ad-chip ad-chip-sm', 'ad-chip-green' => $usuario->email_verified_at !== null])>{{ $usuario->email_verified_at !== null ? 'Verificado' : 'Sin verificar' }}</span>
                            </td>
                            <td class="p-4">
                                @if ($usuario->acepta_comunidad)
                                    <span class="ad-chip ad-chip-sm ad-chip-green" title="Aceptó el {{ $usuario->acepta_comunidad_at?->translatedFormat('d M Y') }}">Acepta</span>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="p-4 text-gray-600">{{ $usuario->created_at?->translatedFormat('d M Y') ?? '—' }}</td>
                            <td class="p-4">
                                {{-- flex-nowrap: las acciones son iconos y caben todas en una fila;
                                     dejarlas envolver es lo que rompía el alto de la fila. --}}
                                <div class="flex flex-nowrap items-center justify-end gap-1.5">
                                    <x-acciones-verificacion :user="$usuario" />

                                    @if ($usuario->id === auth()->id())
                                        {{-- La propia cuenta se gestiona en Mi cuenta: allí el cambio de
                                             contraseña pide la actual, y degradarse el rol dejaría a la
                                             plataforma sin quién revierta el cambio. --}}
                                        <flux:tooltip content="Tu propia cuenta se edita en Mi cuenta">
                                            <span class="ad-btn-icon cursor-not-allowed opacity-40" aria-label="Tu propia cuenta se edita en Mi cuenta">
                                                <flux:icon.lock-closed class="size-[18px]" />
                                            </span>
                                        </flux:tooltip>
                                    @else
                                        <flux:tooltip content="Editar nombre, correo y contraseña">
                                            <button
                                                type="button"
                                                wire:click="abrirEdicionDatos({{ $usuario->id }})"
                                                class="ad-btn-icon"
                                                aria-label="Editar los datos de {{ $usuario->name }}"
                                            ><flux:icon.pencil-square class="size-[18px]" /></button>
                                        </flux:tooltip>

                                        <flux:tooltip content="Cambiar tipo de usuario">
                                            <button
                                                type="button"
                                                wire:click="abrirCambioRol({{ $usuario->id }})"
                                                class="ad-btn-icon"
                                                aria-label="Cambiar el tipo de usuario de {{ $usuario->name }}"
                                            ><flux:icon.arrows-right-left class="size-[18px]" /></button>
                                        </flux:tooltip>

                                        <flux:tooltip content="Eliminar cuenta">
                                            <button
                                                type="button"
                                                wire:click="abrirEliminar({{ $usuario->id }})"
                                                class="ad-btn-icon ad-btn-icon-danger"
                                                aria-label="Eliminar la cuenta de {{ $usuario->name }}"
                                            ><flux:icon.trash class="size-[18px]" /></button>
                                        </flux:tooltip>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="p-10 text-center">
                                <flux:icon.users class="mx-auto size-8 text-gray-400" />
                                <h2 class="mt-3 font-bold">{{ $hayFiltros ? 'Ninguna cuenta cumple estos filtros' : 'Todavía no hay usuarios' }}</h2>
                                @if ($hayFiltros)
                                    <button type="button" wire:click="limpiarFiltros" class="ad-btn-ghost ad-btn-sm mt-4">Limpiar filtros</button>
                                @else
                                    <button type="button" wire:click="abrirCrearUsuario" class="ad-btn-primary ad-btn-sm mt-4">Crear usuario</button>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if ($usuarios->hasPages())
        <div class="mt-6">{{ $usuarios->links() }}</div>
    @endif

    <flux:modal name="editar-datos" class="max-w-lg" wire:close="$set('editandoDatosId', null)">
        <form wire:submit="guardarDatos" class="space-y-5">
            <div>
                <flux:heading size="lg">Editar cuenta</flux:heading>
                @if ($editEmailOriginal !== '')
                    <flux:text class="mt-1 truncate">{{ $editEmailOriginal }}</flux:text>
                @endif
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="editNombres" label="Nombres" />
                <flux:input wire:model="editApellidos" label="Apellidos" />
            </div>

            <flux:input wire:model="editEmail" label="Correo electrónico" type="email" />

            <div>
                <flux:input
                    wire:model="editPassword"
                    label="Contraseña nueva"
                    type="password"
                    autocomplete="new-password"
                    placeholder="Déjalo en blanco para no cambiarla"
                    viewable
                />
                <button type="button" wire:click="generarPasswordEdicion" class="ad-btn-ghost ad-btn-sm mt-2">
                    Generar una contraseña segura
                </button>
            </div>

            <div class="rounded-lg border border-line-2 bg-gray-50 p-3.5 text-[12.5px] text-gray-600 dark:bg-[#2A2D30] dark:text-gray-300">
                Si cambias el correo, la cuenta <b>vuelve a quedar sin verificar</b>: nadie ha
                demostrado aún controlar la dirección nueva. Desde la lista puedes reenviarle el
                enlace o darla por verificada.
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <flux:modal.close><flux:button variant="ghost" type="button">Cancelar</flux:button></flux:modal.close>
                <flux:button variant="primary" type="submit" wire:loading.attr="disabled" wire:target="guardarDatos">Guardar cambios</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="eliminar-usuario" class="max-w-lg" wire:close="$set('eliminandoId', null)">
        <div class="space-y-5">
            <div>
                <flux:heading size="lg">Eliminar cuenta</flux:heading>
                @if ($eliminandoNombre !== '')
                    <flux:text class="mt-1 truncate">{{ $eliminandoNombre }} · {{ $eliminandoEmail }}</flux:text>
                @endif
            </div>

            {{-- El borrado no se bloquea nunca: el superadministrador puede llevarse por
                 delante una empresa y su contabilidad si eso es lo que quiere. Lo que no
                 puede es hacerlo sin enterarse, y de eso se encarga este bloque. --}}
            @if ($eliminandoPagosConfirmados > 0)
                <div class="rounded-lg border border-[#E7B6AE] bg-[#FBEDEA] p-3.5 text-[13px] font-semibold text-[#A93226] dark:border-red-900 dark:bg-red-950/40 dark:text-red-300">
                    Se borrarán también
                    {{ $eliminandoPagosConfirmados === 1 ? '1 pago confirmado' : $eliminandoPagosConfirmados.' pagos confirmados' }}
                    de esta empresa. Ese historial de cobros no se puede recuperar.
                </div>
            @endif

                <div class="rounded-lg border border-line-2 bg-gray-50 p-3.5 dark:bg-[#2A2D30]">
                    <p class="text-[12.5px] font-bold text-ink">Esto no se puede deshacer. Se elimina también:</p>
                    <ul class="mt-2 space-y-1.5">
                        @foreach ($eliminandoArrastra as $consecuencia)
                            <li class="flex gap-2 text-[12.5px] text-gray-600 dark:text-gray-300">
                                <flux:icon.minus class="mt-0.5 size-4 flex-none" />{{ $consecuencia }}
                            </li>
                        @endforeach
                    </ul>
                </div>

                @if ($eliminandoTraspaso !== null)
                    <div class="rounded-lg border border-[#BFE6CD] bg-match-100/60 p-3.5 text-[12.5px] text-gray-700 dark:text-gray-200">
                        Su empresa <b>no se borra</b>: queda a cargo de {{ $eliminandoTraspaso }}, del mismo equipo.
                    </div>
                @endif

                <flux:text>Para confirmar, escribe <strong class="font-bold text-ink">ELIMINAR</strong> en el siguiente cuadro.</flux:text>

                <flux:input wire:model.live.debounce.200ms="confirmacionTexto" placeholder="ELIMINAR" autocomplete="off" />
                @error('confirmacionTexto')<flux:text class="text-[#A93226] dark:text-red-400">{{ $message }}</flux:text>@enderror

            <div class="flex justify-end gap-2 pt-2">
                <flux:modal.close><flux:button variant="ghost" type="button">Cancelar</flux:button></flux:modal.close>
                <flux:button
                    variant="danger"
                    wire:click="eliminar"
                    wire:loading.attr="disabled"
                    wire:target="eliminar"
                    :disabled="mb_strtoupper(trim($confirmacionTexto)) !== 'ELIMINAR'"
                >Eliminar definitivamente</flux:button>
            </div>
        </div>
    </flux:modal>

    <flux:modal name="crear-usuario" class="max-w-xl">
        <form wire:submit="crearUsuario" class="space-y-5">
            <div>
                <flux:heading size="lg">Crear usuario</flux:heading>
                <flux:text class="mt-1">La cuenta queda con el correo verificado: la persona entra con estas credenciales sin pasar por el enlace de confirmación.</flux:text>
            </div>

            <x-campo-select id="nuevo-rol" label="Tipo de usuario" error="nuevoRol" wire:model.live="nuevoRol">
                @foreach (\App\Livewire\Admin\Usuarios::opcionesDeTipo() as $clave => $etiqueta)
                    <option value="{{ $clave }}">{{ $etiqueta }}</option>
                @endforeach
            </x-campo-select>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="nuevoNombres" label="Nombres" placeholder="María José" />
                <flux:input wire:model="nuevoApellidos" label="Apellidos" placeholder="Rojas Contreras" />
            </div>

            <flux:input wire:model="nuevoEmail" label="Correo electrónico" type="email" placeholder="persona@correo.cl" />

            <div>
                <flux:input wire:model="nuevoPassword" label="Contraseña" type="password" autocomplete="new-password" placeholder="Mínimo 8 caracteres" viewable />
                <button type="button" wire:click="generarPassword" class="ad-btn-ghost ad-btn-sm mt-2">
                    Generar una contraseña segura
                </button>
            </div>

            @if (in_array($nuevoRol, ['empresa', \App\Livewire\Admin\Usuarios::ADMIN_EMPRESA], true))
                <div class="space-y-4 rounded-lg border border-line-2 p-4">
                    <x-campo-select id="nueva-empresa" label="Empresa" error="nuevaEmpresaId" wire:model.live="nuevaEmpresaId">
                        <option value="">Crear una empresa nueva</option>
                        @foreach ($empresasDisponibles as $empresaDisponible)
                            <option value="{{ $empresaDisponible->id }}">{{ $empresaDisponible->etiquetaParaSelector() }}</option>
                        @endforeach
                    </x-campo-select>

                    @if ($nuevaEmpresaId === '')
                        <flux:input wire:model="nuevaRazonSocial" label="Razón social" placeholder="Consultora Ejemplo SpA" />

                        <div class="grid gap-4 sm:grid-cols-2">
                            <flux:input wire:model.blur="nuevoRut" label="RUT de la empresa" placeholder="76.123.456-7" />
                            <flux:input wire:model="nuevoTelefono" label="Teléfono" placeholder="+56 9 1234 5678" />
                        </div>

                        <p class="text-[12.5px] text-gray-600 dark:text-gray-300">
                            La empresa nace <b>activada</b> con estos antecedentes. El plan se asigna aparte, en la pantalla de Empresas.
                        </p>
                    @else
                        <p class="text-[12.5px] text-gray-600 dark:text-gray-300">
                            La cuenta se suma como usuario adicional de esa empresa (máximo {{ \App\Models\Empresa::MAX_USUARIOS_ADICIONALES }}) y hereda su plan y su estado.
                        </p>
                    @endif
                </div>
            @endif

            <div class="flex justify-end gap-2 pt-2">
                <flux:modal.close><flux:button variant="ghost" type="button">Cancelar</flux:button></flux:modal.close>
                <flux:button variant="primary" type="submit" wire:loading.attr="disabled" wire:target="crearUsuario">Crear cuenta</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="cambiar-rol" class="max-w-lg" wire:close="$set('editandoId', null)">
        <form wire:submit="cambiarRol" class="space-y-5">
            <div>
                <flux:heading size="lg">Cambiar tipo de usuario</flux:heading>
                @if ($editandoNombre !== '')
                    <flux:text class="mt-1 truncate">{{ $editandoNombre }} · {{ $editandoEmail }}</flux:text>
                @endif
            </div>

            <x-campo-select id="rol-nuevo" label="Tipo de usuario" error="rolNuevo" wire:model.live="rolNuevo">
                @foreach (\App\Livewire\Admin\Usuarios::opcionesDeTipo() as $clave => $etiqueta)
                    <option value="{{ $clave }}">{{ $etiqueta }}{{ $clave === $rolActual ? ' (actual)' : '' }}</option>
                @endforeach
            </x-campo-select>

            @if ($empresaPropia !== null && $rolNuevo !== 'postulante')
                <div class="rounded-lg border border-line-2 p-3.5 text-[12.5px] text-gray-600 dark:text-gray-300">
                    Administra la empresa <b>{{ $empresaPropia }}</b> como contacto principal y la conserva
                    {{ $rolNuevo === 'empresa' ? '' : 'también como administrador' }}.
                </div>
            @elseif (in_array($rolNuevo, ['empresa', \App\Livewire\Admin\Usuarios::ADMIN_EMPRESA], true))
                <div class="space-y-2">
                    <x-campo-select id="empresa-asociada" label="Empresa" error="empresaAsociadaId" wire:model.live="empresaAsociadaId">
                        <option value="">{{ $rolNuevo === 'empresa' ? 'Sin empresa' : 'Elige una empresa' }}</option>
                        <option value="{{ \App\Livewire\Admin\Usuarios::EMPRESA_NUEVA }}">+ Crear una empresa nueva</option>
                        @foreach ($empresasDisponibles as $empresaDisponible)
                            <option value="{{ $empresaDisponible->id }}">{{ $empresaDisponible->etiquetaParaSelector() }}</option>
                        @endforeach
                    </x-campo-select>
                    @if ($empresaAsociadaId === \App\Livewire\Admin\Usuarios::EMPRESA_NUEVA)
                        <div class="space-y-4 rounded-lg border border-line-2 p-4">
                            <flux:input wire:model="cambioRazonSocial" label="Razón social" placeholder="Consultora Ejemplo SpA" />
                            <div class="grid gap-4 sm:grid-cols-2">
                                <flux:input wire:model.blur="cambioRut" label="RUT de la empresa" placeholder="76.123.456-7" />
                                <flux:input wire:model="cambioTelefono" label="Teléfono" placeholder="+56 9 1234 5678" />
                            </div>
                            <p class="text-[12.5px] text-gray-600 dark:text-gray-300">
                                La empresa nace <b>activada</b> y esta cuenta queda como su contacto principal.
                            </p>
                        </div>
                    @else
                        <p class="text-[12.5px] text-gray-600 dark:text-gray-300">
                            @if ($rolNuevo === 'empresa')
                                La cuenta opera esa empresa como usuario adicional (máximo {{ \App\Models\Empresa::MAX_USUARIOS_ADICIONALES }}).
                            @else
                                Entra a la administración y también al panel de esta empresa, y se mueve entre ambos con el conmutador del encabezado. Ocupa uno de sus {{ \App\Models\Empresa::MAX_USUARIOS_ADICIONALES }} cupos de usuarios adicionales.
                            @endif
                        </p>
                    @endif
                </div>
            @endif

            <div class="rounded-lg border border-line-2 bg-gray-50 p-3.5 text-[12.5px] text-gray-600 dark:bg-[#2A2D30] dark:text-gray-300">
                Solo cambia el tipo de cuenta. La ficha de postulante o la empresa asociada
                <b>no se eliminan</b>, así que el cambio se puede revertir. La persona
                completará lo que falte del nuevo rol la próxima vez que entre.
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <flux:modal.close><flux:button variant="ghost" type="button">Cancelar</flux:button></flux:modal.close>
                <flux:button variant="primary" type="submit" wire:loading.attr="disabled" wire:target="cambiarRol">Guardar cambio</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
