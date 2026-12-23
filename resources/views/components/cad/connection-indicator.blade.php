@if(config('cad.show_connection_indicator', true))
    <span x-data="{
            state: 'connecting',
            mode: 'ws',
            connectedAt: null,
            elapsed: '00:00',
            timer: null,
            init() {
                this.bindConnection();
                window.addEventListener('online', () => this.refreshState());
                window.addEventListener('offline', () => {
                    this.state = 'offline';
                    this.connectedAt = null;
                    this.elapsed = '00:00';
                });
                this.timer = setInterval(() => this.tick(), 1000);
            },
            bindConnection() {
                const pusherConn = window.Echo?.connector?.pusher?.connection;
                if (pusherConn) {
                    this.mode = 'ws';
                    this.applyPusherState(pusherConn.state);
                    pusherConn.bind('state_change', ({ current }) => this.applyPusherState(current));
                } else {
                    this.mode = 'http';
                    this.refreshState();
                }
            },
            applyPusherState(raw) {
                if (!navigator.onLine) {
                    this.state = 'offline';
                    this.connectedAt = null;
                    return;
                }
                if (raw === 'connected') {
                    if (this.state !== 'connected') {
                        this.connectedAt = Date.now();
                    }
                    this.state = 'connected';
                } else if (raw === 'connecting' || raw === 'initialized') {
                    this.state = 'connecting';
                    this.connectedAt = null;
                } else {
                    this.state = 'disconnected';
                    this.connectedAt = null;
                }
            },
            refreshState() {
                if (!navigator.onLine) {
                    this.state = 'offline';
                    this.connectedAt = null;
                    return;
                }
                const pusherConn = window.Echo?.connector?.pusher?.connection;
                if (pusherConn) {
                    this.applyPusherState(pusherConn.state);
                } else {
                    if (this.state !== 'connected') {
                        this.connectedAt = Date.now();
                    }
                    this.state = 'connected';
                }
            },
            tick() {
                if (this.state !== 'connected' || !this.connectedAt) {
                    this.elapsed = '00:00';
                    return;
                }
                const sec = Math.max(0, Math.floor((Date.now() - this.connectedAt) / 1000));
                const h = Math.floor(sec / 3600);
                const m = String(Math.floor((sec % 3600) / 60)).padStart(2, '0');
                const s = String(sec % 60).padStart(2, '0');
                this.elapsed = h > 0 ? `${String(h).padStart(2, '0')}:${m}:${s}` : `${m}:${s}`;
            },
            get label() {
                if (this.state === 'connected') return (this.mode === 'ws' ? 'WS EN LÍNEA' : 'EN LÍNEA') + ' · ' + this.elapsed;
                if (this.state === 'connecting') return 'CONECTANDO...';
                if (this.state === 'offline') return 'SIN RED';
                return 'WS DESCONECTADO';
            },
            get tooltip() {
                if (this.state === 'connected') {
                    return this.mode === 'ws'
                        ? 'WebSocket conectado en tiempo real'
                        : 'Conexión activa por sincronización periódica';
                }
                if (this.state === 'connecting') return 'Estableciendo conexión en tiempo real...';
                return 'Sin conexión en tiempo real; intentando reconectar';
            }
        }"
          x-init="init()"
          :title="tooltip"
          :class="{
              'bg-[#16835D]/15 text-[#11684A] dark:bg-[#16835D]/25 dark:text-[#6EE7B7] border-[#16835D]/30': state === 'connected',
              'bg-amber-500/15 text-amber-800 dark:text-amber-300 border-amber-500/30': state === 'connecting',
              'bg-red-500/15 text-red-700 dark:text-red-300 border-red-500/30': state === 'disconnected' || state === 'offline',
          }"
          class="inline-flex items-center gap-1.5 text-[11px] font-bold border px-2.5 py-0.5 rounded-md font-mono cad-tabular transition-colors"
          data-cad-connection-indicator>
        <span class="w-2 h-2 rounded-full"
              :class="{
                  'bg-[#16835D]': state === 'connected',
                  'bg-amber-500 animate-pulse': state === 'connecting',
                  'bg-red-600 animate-pulse': state === 'disconnected' || state === 'offline',
              }"></span>
        <span x-text="label">CONECTANDO...</span>
    </span>
@endif
