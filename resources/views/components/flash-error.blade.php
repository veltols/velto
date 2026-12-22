@if(session('error'))
    <div role="alert" style="background:#fef2f2;border:1px solid #fecaca;color:#991b1b;border-radius:6px;padding:12px 16px;margin:0 0 20px;font-size:14px;line-height:1.5;">
        {{ session('error') }}
    </div>
@endif
