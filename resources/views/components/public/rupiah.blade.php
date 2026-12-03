@props(['amount'])

<span {{ $attributes }}>{{ $amount === null ? 'Belum tersedia' : 'Rp'."\u{00a0}".number_format($amount, 0, ',', '.') }}</span>
