@props(['summary', 'items'])

<details class="budget-breakdown">
    <summary><h2>Rincian pos anggaran</h2></summary>
    <div class="budget-breakdown__groups">
        @foreach ($summary as $key => $pos)
            <section aria-labelledby="rincian-{{ $key }}">
                <h3 id="rincian-{{ $key }}">{{ $pos['label'] }}</h3>
                @if (!empty($items[$key]))
                    <dl>
                        @foreach ($items[$key] as $baris)
                            <div>
                                <dt>{{ $baris['label'] }}</dt>
                                <dd><x-public.rupiah :amount="$baris['jumlah']" /></dd>
                            </div>
                        @endforeach
                        <div class="budget-breakdown__total">
                            <dt>Total</dt>
                            <dd><x-public.rupiah :amount="array_sum(array_column($items[$key], 'jumlah'))" /></dd>
                        </div>
                    </dl>
                @else
                    <p>Rincian belum tersedia.</p>
                @endif
            </section>
        @endforeach
    </div>
</details>
