@php
  use App\Models\Setting;

  $secretariat = trim((string) Setting::get('secretariat'));
  $secretariatLine = $secretariat !== ''
      ? trim('Sekretariat '.preg_replace('/^Sekretariat\s*/i', '', $secretariat))
      : '';
  $email = trim((string) Setting::get('email'));
  $instagram = trim((string) Setting::get('instagram'));
  $instagramHandle = ltrim($instagram, '@');
@endphp

<footer class="ft-dark">
  <div class="w ft-top">
    <div class="ft-brand">
      <div class="fl">
        <img src="{{ asset('images/hipmi.webp') }}" alt="HIPMI PT" width="399" height="400" loading="lazy" decoding="async">
        <img src="{{ asset('images/itb.webp') }}" alt="ITB PalComTech" width="244" height="300" loading="lazy" decoding="async">
        <b>HIPMI PT &middot; ITB PalComTech</b>
      </div>
      @if ($secretariatLine || $email)
        <p class="ft-meta">
          @if ($secretariatLine)
            {{ $secretariatLine }}
          @endif
          @if ($secretariatLine && $email)
            &middot;
          @endif
          @if ($email)
            <a href="mailto:{{ $email }}">{{ $email }}</a>
          @endif
        </p>
      @endif
    </div>

    <div class="ft-pills">
      @if ($instagramHandle)
        <a class="ft-pill" href="https://instagram.com/{{ $instagramHandle }}" target="_blank" rel="noopener noreferrer">
          {{ '@'.$instagramHandle }}
        </a>
      @endif
      <a class="ft-pill ft-pill-warn" href="{{ route('report-bug') }}" wire:navigate>
        Lapor Bug
      </a>
    </div>
  </div>

  <div class="w ft-bot">
    <span>&copy; {{ date('Y') }} HIPMI PT PalComTech. Seluruh hak cipta dilindungi.</span>
    <a class="ft-admin" href="{{ route('admin.login') }}">Admin &rarr;</a>
  </div>
</footer>
