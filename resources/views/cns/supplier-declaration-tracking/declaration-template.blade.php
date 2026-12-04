@php
    $isPdf = $isPdf ?? false;
    $logoSrc = $isPdf ? public_path('assets/images/iscc-logo.png') : asset('assets/images/iscc-logo.png');
    $d = $declaration ?? [];
    $nama = $d['nama'] ?? '-';
    $alamat = $d['alamat'] ?? '-';
    $gps = $d['gps'] ?? '-';
    $phone = $d['phone'] ?? '-';
    $place = $d['gudang_name'] ?? '-';
    $tanggal = $d['tanggal'] ?? '-';
    $signatoryName = $d['karyawan'] ?? '-';
    $ttd = $d['ttd'] ?? null;
    $isFiveTons = !empty($d['is_five_tons']);
    $isAnimalOrigin = !empty($d['is_animal_origin']);
@endphp
<div class="iscc-sd-doc" style="font-family: Arial, Helvetica, sans-serif; color: #111; font-size: {{ $isPdf ? '10pt' : '12px' }}; line-height: 1.38; background: #fff; {{ $isPdf ? '' : 'padding: 16px; border: 1px solid #dee2e6; border-radius: 4px;' }}">
    <div style="text-align: center; font-weight: bold; font-size: {{ $isPdf ? '12.5pt' : '15px' }}; margin-bottom: 10px;">
        ISCC Self-Declaration for Points of Origin Generating Used Cooking Oil (UCO)
    </div>

    <table style="width: 100%; border-collapse: collapse; border: 1px solid #222;">
        <tr>
            <td colspan="3" style="border: 1px solid #222; padding: 5px 8px; font-weight: bold; background: #f8f9fa;">
                Information about the Point of Origin (e.g. restaurant, catering facility, etc.):
            </td>
        </tr>
        <tr>
            <td style="border: 1px solid #222; padding: 4px 8px; width: 28%;">Name</td>
            <td colspan="2" style="border: 1px solid #222; padding: 4px 8px;">{{ $nama }}</td>
        </tr>
        <tr>
            <td style="border: 1px solid #222; padding: 4px 8px;">Street address</td>
            <td colspan="2" style="border: 1px solid #222; padding: 4px 8px;">{{ $alamat }}</td>
        </tr>
        <tr>
            <td style="border: 1px solid #222; padding: 4px 8px;">Postcode, location</td>
            <td colspan="2" style="border: 1px solid #222; padding: 4px 8px;">{{ $gps }}</td>
        </tr>
        <tr>
            <td style="border: 1px solid #222; padding: 4px 8px;">Country</td>
            <td colspan="2" style="border: 1px solid #222; padding: 4px 8px;">Indonesia</td>
        </tr>
        <tr>
            <td style="border: 1px solid #222; padding: 4px 8px;">Phone number</td>
            <td colspan="2" style="border: 1px solid #222; padding: 4px 8px;">{{ $phone }}</td>
        </tr>
        <tr>
            <td colspan="2" style="border: 1px solid #222; padding: 4px 8px;">
                The amount of UCO produced by the Point of Origin is 5 (five) or more metric tons per month<sup>1</sup>
            </td>
            <td style="border: 1px solid #222; padding: 4px 8px; width: 7%; text-align: center; font-size: 14px;">
                {!! $isFiveTons ? '&#9745;' : '&#9744;' !!}
            </td>
        </tr>
        <tr>
            <td colspan="2" style="border: 1px solid #222; padding: 4px 8px;">
                The UCO produced by the Point of Origin is entirely or partly of animal origin<sup>2</sup>
            </td>
            <td style="border: 1px solid #222; padding: 4px 8px; text-align: center; font-size: 14px;">
                {!! $isAnimalOrigin ? '&#9745;' : '&#9744;' !!}
            </td>
        </tr>
        <tr>
            <td style="border: 1px solid #222; padding: 4px 8px;">
                Recipient of the UCO<br>(Collecting Point)
            </td>
            <td colspan="2" style="border: 1px solid #222; padding: 4px 8px; vertical-align: middle;">
                PT Green Energi Utama
            </td>
        </tr>
        <tr>
            <td colspan="3" style="border: 1px solid #222; padding: 7px 10px;">
                <div style="font-weight: bold; margin-bottom: 5px;">
                    By signing this self-declaration, the signatory acknowledges and confirms the following:
                </div>
                <ol style="margin: 0; padding-left: 18px;">
                    <li style="margin-bottom: 4px;">
                        UCO refers to oil and fat of vegetable or animal origin which has been used to cook food for human consumption.
                        Deliveries of UCO covered under this self-declaration consist entirely of UCO and are not mixed with any other oil or fat that doesn&rsquo;t comply with the definition of UCO.
                    </li>
                    <li style="margin-bottom: 4px;">
                        UCO covered under this self-declaration meets the definition of a waste. This means the UCO is a material that the Point of Origin discards or intends to or is required to discard and that the UCO was not intentionally modified or contaminated to meet this definition.
                    </li>
                    <li style="margin-bottom: 4px;">
                        Documentation of UCO quantities delivered is available.
                    </li>
                    <li style="margin-bottom: 4px;">
                        Applicable national legislation regarding waste prevention and management (e.g. for transport, supervision, etc.) is complied with.
                    </li>
                    <li style="margin-bottom: 4px;">
                        Auditors from certification bodies or from ISCC, both possibly accompanied by a representative of the Collecting Point, can examine, with or without prior announcement, on-site or by contacting the signatory (e.g. via telephone), whether the relevant requirements of ISCC EU are complied with and the statements made in this self-declaration are correct. Auditors of certification bodies may be accompanied by inspectors who monitor their activities.
                    </li>
                    <li style="margin-bottom: 4px;">
                        The information on this self-declaration may be forwarded by the Collecting Point to and reviewed by the certification body of the Collecting Point and by ISCC. The certification body and ISCC keep all data provided in this self-declaration confidential and will not disclose them to third parties unless there are legal obligations, official or judicial orders or requirements of the European Commission applying to ISCC EU to disclose them to third parties.
                    </li>
                    <li style="margin-bottom: 2px;">
                        If audits of certification bodies or ISCC reveal that relevant ISCC requirements are not complied with or declarations made in this self-declaration are not correct, and if the Point of Origin is thereupon excluded as supplier of ISCC certified material, ISCC is entitled to <strong>publish the exclusion of the Point of Origin</strong> on the ISCC website.
                    </li>
                </ol>
            </td>
        </tr>
    </table>

    <table style="width: 100%; border-collapse: collapse; border: 1px solid #222; border-top: none;">
        <tr>
            <td style="border: 1px solid #222; border-top: none; padding: 14px 8px; width: 30%; text-align: center; vertical-align: middle; height: 70px;">
                {{ $place }},<br>{{ $tanggal }}
            </td>
            <td style="border: 1px solid #222; border-top: none; padding: 14px 8px; width: 35%; text-align: center; vertical-align: middle;">
                {{ $signatoryName }}
            </td>
            <td style="border: 1px solid #222; border-top: none; padding: 8px; width: 35%; text-align: center; vertical-align: middle;">
                @if(!empty($ttd))
                    <img src="{{ $ttd }}" alt="Signature" style="max-height: 60px; max-width: 160px;">
                @else
                    &nbsp;
                @endif
            </td>
        </tr>
        <tr>
            <td style="border: 1px solid #222; padding: 4px 8px; text-align: center;">Place, date</td>
            <td style="border: 1px solid #222; padding: 4px 8px; text-align: center;">Full name and function of signatory</td>
            <td style="border: 1px solid #222; padding: 4px 8px; text-align: center;">Signature</td>
        </tr>
    </table>

    <div style="font-size: {{ $isPdf ? '8pt' : '10.5px' }}; color: #222; margin-top: 8px; line-height: 1.35;">
        <div style="margin-bottom: 4px;">
            <sup>1</sup> 5 (five) metric tons of UCO equal to approx. 5,4 (five point four) cubic metre / 5435 (five thousand four hundred thirty-five) litres / 1436 (one thousand four hundred thirty-six) gallons
        </div>
        <div style="margin-bottom: 4px;">
            <sup>2</sup> If this field is marked, it is assumed that the UCO produced by the Point of Origin is (at least partly) from animal origin (e.g. from using lard, butter, tallow, etc.) and that the Collecting Point cannot sell the UCO from this Point of Origin as being &ldquo;entirely of vegetable origin&rdquo;. If this field is not marked, this means that the Point of Origin exclusively uses vegetable oil (e.g. rapeseed or sunflower oil) and no oil or fat of animal origin for cooking or frying.<br>
            <strong>Note:</strong> Vegetable oil which has been used for cooking or frying meat and which therefore contains an unavoidable part of animal origin can still be considered as &ldquo;UCO entirely of vegetable origin&rdquo;.
        </div>
    </div>

    <table style="width: 100%; border-collapse: collapse; margin-top: 10px; font-size: {{ $isPdf ? '8.5pt' : '11px' }}; color: #333;">
        <tr>
            <td style="width: 35%; vertical-align: middle;">
                @if(!$isPdf || file_exists($logoSrc))
                    <img src="{{ $logoSrc }}" alt="ISCC" style="height: 38px;" onerror="this.style.display='none'">
                @endif
            </td>
            <td style="width: 35%; text-align: center; vertical-align: middle;">
                Version 2.1 (as of March 2024)
            </td>
            <td style="width: 30%; text-align: right; vertical-align: middle;">
                Copyright &copy; ISCC System GmbH
            </td>
        </tr>
    </table>
</div>
