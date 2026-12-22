<div class="refund">
    <div>
        <b>{{ money($refund->amount) }} ₺ iade</b>
        <span class="badge badge-{{ ['done' => 'success', 'manual' => 'warning', 'processing' => 'info', 'failed' => 'danger'][$refund->status] }}">{{ ['done' => 'Tamamlandı', 'manual' => 'Elle gönderilecek', 'processing' => 'Gönderiliyor', 'failed' => 'Gönderilemedi'][$refund->status] }}</span>
        @if ($refund->note)<br><small class="text-muted">{{ $refund->note }}</small>@endif
    </div>
    @if ($refund->status !== 'done')
        <form method="post" action="{{ route('admin.refunds.operate', $refund->id) }}">
            @csrf
            @if ($refund->status === 'failed')
                <button class="btn btn-sm btn-primary" name="operation" value="retry">Yeniden Dene</button>
            @endif
            <button class="btn btn-sm btn-outline-success" name="operation" value="done" data-confirm="Parayı müşteriye kendiniz gönderdiniz mi? İade tamamlandı olarak işaretlenir.">Elle İade Ettim</button>
        </form>
    @endif
</div>
