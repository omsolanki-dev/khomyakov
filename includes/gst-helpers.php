<?php
/**
 * GST Calculation Helpers
 */

/**
 * Calculate GST and Taxable Value from Inclusive Price
 * Formula: Taxable Value = Price / (1 + GST/100)
 *          GST Amount = Price - Taxable Value
 */
function calculateGST($price, $gstRate) {
    $taxable = $price / (1 + ($gstRate / 100));
    $gst = $price - $taxable;

    return [
        'taxable' => round($taxable, 2),
        'gst' => round($gst, 2)
    ];
}

/**
 * Split GST into CGST/SGST or IGST based on state codes
 * @param float $gstAmount
 * @param string $customerStateCode
 * @param string $storeStateCode
 * @return array
 */
function getTaxSplit($gstAmount, $customerStateCode, $storeStateCode) {
    if ($customerStateCode === $storeStateCode) {
        return [
            'cgst' => round($gstAmount / 2, 2),
            'sgst' => round($gstAmount / 2, 2),
            'igst' => 0.00,
            'type' => 'intra' // Same state
        ];
    } else {
        return [
            'cgst' => 0.00,
            'sgst' => 0.00,
            'igst' => round($gstAmount, 2),
            'type' => 'inter' // Different state
        ];
    }
}

/**
 * Convert number to Indian currency words
 */
function numberToWords($number) {
    $no = (int)floor($number);
    $point = (int)round(($number - $no) * 100);
    $hundred = null;
    $digits_1 = strlen($no);
    $i = 0;
    $str = array();
    $words = array('0' => '', '1' => 'one', '2' => 'two',
        '3' => 'three', '4' => 'four', '5' => 'five', '6' => 'six',
        '7' => 'seven', '8' => 'eight', '9' => 'nine',
        '10' => 'ten', '11' => 'eleven', '12' => 'twelve',
        '13' => 'thirteen', '14' => 'fourteen',
        '15' => 'fifteen', '16' => 'sixteen', '17' => 'seventeen',
        '18' => 'eighteen', '19' => 'nineteen', '20' => 'twenty',
        '30' => 'thirty', '40' => 'forty', '50' => 'fifty',
        '60' => 'sixty', '70' => 'seventy',
        '80' => 'eighty', '90' => 'ninety');
    $digits = array('', 'hundred', 'thousand', 'lakh', 'crore');
    while ($i < $digits_1) {
        $divider = ($i == 2) ? 10 : 100;
        $number = floor($no % $divider);
        $no = floor($no / $divider);
        $i += ($divider == 10) ? 1 : 2;
        if ($number) {
            $plural = (($counter = count($str)) && $number > 9) ? 's' : null;
            $hundred = ($counter == 1 && $str[0]) ? ' and ' : null;
            $str [] = ($number < 21) ? $words[$number] .
                " " . $digits[$counter] . $plural . " " . $hundred
                :
                $words[floor($number / 10) * 10]
                . " " . $words[$number % 10] . " "
                . $digits[$counter] . $plural . " " . $hundred;
        } else $str[] = null;
    }
    $str = array_reverse($str);
    $result = implode('', $str);
    $res = $result . "Rupees";
    if ($point) {
        $point_str = ($point < 21) ? $words[$point] : $words[floor($point / 10) * 10] . " " . $words[$point % 10];
        $res .= " and " . trim($point_str) . " Paise";
    }
    return ucwords(trim($res)) . " Only";
}

/**
 * List of Indian States and GST Codes
 */
function getIndianStates() {
    $states = [
        '01' => 'Jammu and Kashmir',
        '02' => 'Himachal Pradesh',
        '03' => 'Punjab',
        '04' => 'Chandigarh',
        '05' => 'Uttarakhand',
        '06' => 'Haryana',
        '07' => 'Delhi',
        '08' => 'Rajasthan',
        '09' => 'Uttar Pradesh',
        '10' => 'Bihar',
        '11' => 'Sikkim',
        '12' => 'Arunachal Pradesh',
        '13' => 'Nagaland',
        '14' => 'Manipur',
        '15' => 'Mizoram',
        '16' => 'Tripura',
        '17' => 'Meghalaya',
        '18' => 'Assam',
        '19' => 'West Bengal',
        '20' => 'Jharkhand',
        '21' => 'Odisha',
        '22' => 'Chhattisgarh',
        '23' => 'Madhya Pradesh',
        '24' => 'Gujarat',
        '27' => 'Maharashtra',
        '28' => 'Andhra Pradesh',
        '29' => 'Karnataka',
        '30' => 'Goa',
        '31' => 'Lakshadweep',
        '32' => 'Kerala',
        '33' => 'Tamil Nadu',
        '34' => 'Puducherry',
        '35' => 'Andaman and Nicobar Islands',
        '36' => 'Telangana',
        '37' => 'Andhra Pradesh (New)',
        '38' => 'Ladakh'
    ];
    asort($states);
    return $states;
}
