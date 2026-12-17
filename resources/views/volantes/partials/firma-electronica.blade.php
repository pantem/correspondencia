@if ($firmaElectronica)
    <div class="firma-electronica">
        <div class="firma-titulo">Acuse firmado electrónicamente</div>
        <div>
            <strong>Asistente firmante:</strong> {{ $firmaElectronica->firmante?->name ?? '—' }}
            · <strong>Titular del turno:</strong> {{ $firmaElectronica->titular?->nombre ?? '—' }}
            · <strong>Área del titular:</strong>
            {{ $firmaElectronica->titular?->area?->nombre ?? '—' }}@if ($firmaElectronica->titular?->area?->siglas) ({{ $firmaElectronica->titular->area->siglas }})@endif
        </div>
        <div>
            <strong>Fecha y hora de firma:</strong>
            {{ $firmaElectronica->fecha_firma?->format('d/m/Y H:i:s') ?? '—' }}
        </div>
        <div>
            <strong>Serie del certificado:</strong> {{ $firmaElectronica->serial }}
            · <strong>Algoritmo:</strong> {{ $firmaElectronica->algoritmo }}
        </div>
        <div class="firma-hash">
            <strong>Hash SHA-256:</strong> {{ $firmaElectronica->hash_volante }}
        </div>
        @if ($firmaElectronica->ip_address)
            <div><strong>IP:</strong> {{ $firmaElectronica->ip_address }}</div>
        @endif
    </div>
@endif
