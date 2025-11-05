<?php

namespace App\Exports;

use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ExportUser implements FromCollection, WithHeadings
{
    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        $stringtable = config('global.transction_type_list');
        $data = DB::table('party as p');
        $data->join('users as u', 'u.id', '=', 'p.user_id');
        $data->select('p.srn', 'u.user_name', 'p.party_name', 'p.ac_number', 'p.details');
        $partyarray = $data->get();

        $partyBalances = [];
        
        foreach ($stringtable as $table_type) {
            $allParties = DB::table("transaction_$table_type")
                ->select('dr_party as party')
                ->distinct()
                ->union(
                    DB::table("transaction_$table_type")
                        ->select('cr_party as party')
                        ->distinct()
                )
                ->get();

            foreach ($allParties as $partyRow) {
                $partySrn = $partyRow->party;
                $latestTransaction = DB::table("transaction_$table_type")
                    ->where('dr_party', $partySrn)
                    ->orWhere('cr_party', $partySrn)
                    ->orderBy('srn', 'DESC')
                    ->first();

                if ($latestTransaction) {
                    if ($latestTransaction->dr_party == $partySrn) {
                        $partyBalances[$partySrn][$table_type . '_amount'] = $latestTransaction->dr_party_balance;
                    } else {
                        $partyBalances[$partySrn][$table_type . '_amount'] = $latestTransaction->cr_party_balance;
                    }
                }
            }
        }

        $pendingTransactions = DB::table('pending_transactions')
            ->where('status', 'pending')
            ->select('dr_party', 'cr_party', 'tr_amount', 'currency', 'p_tran_id')
            ->get();

        foreach ($pendingTransactions as $pending) {
            if (strpos($pending->currency, '-') !== false) {
                [$left, $right] = explode('-', $pending->currency);
                $currency = is_null($pending->p_tran_id)
                    ? strtolower(trim($left))
                    : strtolower(trim($right));
            } else {
                $currency = strtolower(trim($pending->currency));
            }
            $dr_party = $pending->dr_party;
            $cr_party = $pending->cr_party;
            $amount = $pending->tr_amount;

            if (!isset($partyBalances[$dr_party][$currency . '_amount'])) {
                $partyBalances[$dr_party][$currency . '_amount'] = 0;
            }
            if (!isset($partyBalances[$cr_party][$currency . '_amount'])) {
                $partyBalances[$cr_party][$currency . '_amount'] = 0;
            }

            $partyBalances[$dr_party][$currency . '_amount'] -= $amount;
            $partyBalances[$cr_party][$currency . '_amount'] += $amount;
        }

        $transaction_data = array();
        foreach ($partyarray as $party) {
            $result['srn'] = $party->srn;
            $result['party_name'] = $party->party_name;
            foreach ($stringtable as $table_type) {
                $result[$table_type . '_amount'] = $partyBalances[$party->srn][$table_type . '_amount'] ?? 0;
            }
            
            $transaction_data[] = $result;
        }
        
        $final_data = collect($transaction_data);
        return $final_data;
    }
    
    public function headings(): array
    {
        $headings = ['Srn', 'Party Name'];

        $types = config('global.transction_type_list');
        foreach ($types as $type) {
            $headings[] = strtoupper($type) . ' Balance';
        }

        return $headings;
    }
}
