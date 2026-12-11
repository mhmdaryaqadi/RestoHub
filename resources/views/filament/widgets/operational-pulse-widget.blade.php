<x-filament-widgets::widget>
    <div style="background: linear-gradient(135deg, #1C1917 0%, #292524 100%); border-radius: 1.25rem; padding: 1.5rem; color: #FFFFFF; box-shadow: 0 14px 30px -14px rgba(28, 25, 23, 0.45); border: 1px solid #292524;">
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1.25rem;">
            <div>
                <div style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.25rem 0.75rem; border-radius: 9999px; background: rgba(234, 88, 12, 0.18); border: 1px solid rgba(234, 88, 12, 0.35); color: #FDBA74; font-size: 0.75rem; font-weight: 700; margin-bottom: 0.625rem;">
                    <span>{{ $todayLabel }}</span>
                </div>
                <h2 style="font-size: 1.375rem; font-weight: 800; letter-spacing: -0.025em; margin: 0; color: #FFFFFF;">
                    {{ $greeting }}, {{ $userName }}
                </h2>
                <p style="font-size: 0.8125rem; color: #A8A29E; margin: 0.25rem 0 0 0;">
                    Meja order aktif <strong style="color: #FFFFFF;">{{ $occupiedTables }}/{{ $totalTables }}</strong>
                    • Tagihan menunggu kasir <strong style="color: {{ $unpaidBills > 0 ? '#FBBF24' : '#FFFFFF' }};">{{ $unpaidBills }}</strong>
                    • Antrean dapur aktif <strong style="color: #FB923C;">{{ $activeKitchen }}</strong>
                </p>
            </div>

            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.625rem;">
                <a href="{{ url('/pos') }}" target="_blank" style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.625rem 1rem; border-radius: 0.875rem; background: #EA580C; color: #FFFFFF; font-size: 0.75rem; font-weight: 800; text-decoration: none; box-shadow: 0 6px 16px -6px rgba(234, 88, 12, 0.7);">
                    <span>Buka Terminal Kasir</span>
                </a>
                <a href="{{ url('/kds') }}" target="_blank" style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.625rem 1rem; border-radius: 0.875rem; background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.14); color: #F5F5F4; font-size: 0.75rem; font-weight: 700; text-decoration: none;">
                    <span>Layar Dapur (KDS)</span>
                </a>
                <a href="{{ url('/admin/menus/create') }}" style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.625rem 1rem; border-radius: 0.875rem; background: #FFFFFF; color: #1C1917; font-size: 0.75rem; font-weight: 800; text-decoration: none;">
                    <span>+ Tambah Menu</span>
                </a>
                <a href="{{ route('admin.reports.export') }}" style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.625rem 1rem; border-radius: 0.875rem; background: rgba(16, 185, 129, 0.22); border: 1px solid rgba(16, 185, 129, 0.45); color: #6EE7B7; font-size: 0.75rem; font-weight: 800; text-decoration: none;">
                    <span>Ekspor Rekap Excel</span>
                </a>
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
