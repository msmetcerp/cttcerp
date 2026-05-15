<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Employee;
use Illuminate\Support\Facades\Hash;

class CoreEmployeeSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        $employees = [
            ['pers_no' => '002', 'name' => 'SUSANTA KUMAR ROUT'],
            ['pers_no' => '005', 'name' => 'CHITARANJAN PATTANAIK'],
            ['pers_no' => '016', 'name' => 'KISHOR CHANDRA NAYAK'],
            ['pers_no' => '017', 'name' => 'RAJAN KOVOOR MADAPPURAKKAL'],
            ['pers_no' => '023', 'name' => 'RAJA SEKHAR LINGAM'],
            ['pers_no' => '033', 'name' => 'MERUPO YOHAN'],
            ['pers_no' => '034', 'name' => 'SAMAR SINGH PATRA'],
            ['pers_no' => '037', 'name' => 'ADHIRAJ MOHAPATRA'],
            ['pers_no' => '040', 'name' => 'SANTOSH KUMAR BEHERA'],
            ['pers_no' => '046', 'name' => 'SUDAM CHARAN SAHOO'],
            ['pers_no' => '048', 'name' => 'SATYA NARAYAN MISHRA'],
            ['pers_no' => '050', 'name' => 'SUBRAT KUMAR SAHOO'],
            ['pers_no' => '051', 'name' => 'PURNA CHANDRA MOHANTY'],
            ['pers_no' => '052', 'name' => 'SURENDRA ALU'],
            ['pers_no' => '054', 'name' => 'NANDIVADA SHIVRAM KRISHNA'],
            ['pers_no' => '056', 'name' => 'ACHUTANANDA PATRA'],
            ['pers_no' => '060', 'name' => 'PRADEEP KUMAR SAHU'],
            ['pers_no' => '064', 'name' => 'RAMESAN RADEEH'],
            ['pers_no' => '069', 'name' => 'KOLUSU VIJAY KUMAR'],
            ['pers_no' => '071', 'name' => 'RAMA CHANDRA NAYAK'],
            ['pers_no' => '075', 'name' => 'SANTOSH KUMAR BADANAIK'],
            ['pers_no' => '077', 'name' => 'SWADESH BHUSAN MISHRA'],
            ['pers_no' => '078', 'name' => 'AMARENDRA JENA'],
            ['pers_no' => '079', 'name' => 'SWARNALATA SAHOO'],
            ['pers_no' => '080', 'name' => 'SATYA BRATA BARIK'],
            ['pers_no' => '082', 'name' => 'SAROJ KUMAR ROUT'],
            ['pers_no' => '083', 'name' => 'BENN RAVI KUMAR'],
            ['pers_no' => '084', 'name' => 'GURU PRADARABINDA RATH'],
            ['pers_no' => '085', 'name' => 'HIMANSHU KUMAR BEHURA'],
            ['pers_no' => '086', 'name' => 'M. DEVARAJU'],
            ['pers_no' => '087', 'name' => 'BALGOPALAN N.M'],
            ['pers_no' => '088', 'name' => 'RAMA CHANDRA HEMBRAM'],
            ['pers_no' => '089', 'name' => 'DEBI PRASAD MAHALA'],
            ['pers_no' => '090', 'name' => 'DILIP KUMAR BISWAL'],
            ['pers_no' => '092', 'name' => 'SIDHARTH PANDA'],
            ['pers_no' => '093', 'name' => 'ASHIQUE RASHID'],
            ['pers_no' => '095', 'name' => 'PRASANTA KUMAR PARIDA'],
            ['pers_no' => '096', 'name' => 'SANTOSH KUMAR SWAIN'],
            ['pers_no' => '097', 'name' => 'RANJIT KUMAR NAYAK'],
            ['pers_no' => '098', 'name' => 'BISWAJEET PARHI'],
            ['pers_no' => '099', 'name' => 'PABITRA MOHAN BEHERA'],
            ['pers_no' => '100', 'name' => 'BASANTA KUMAR SAMANTARAY'],
            ['pers_no' => '102', 'name' => 'SOUMITRA DAS'],
            ['pers_no' => '103', 'name' => 'A. RAMKUMAR'],
            ['pers_no' => '104', 'name' => 'AKSHAYA KUMAR REDDY'],
            ['pers_no' => '105', 'name' => 'S. P. ROLLSAN ROUT'],
            ['pers_no' => '106', 'name' => 'LINGARAJ PATRA'],
            ['pers_no' => '107', 'name' => 'A. A. ANOOP'],
            ['pers_no' => '108', 'name' => 'SUBIR RANJAN CHOUDHURY'],
            ['pers_no' => '109', 'name' => 'DURGA PRASAD RATH'],
            ['pers_no' => '110', 'name' => 'TRILOCHAN MUNDA'],
            ['pers_no' => '111', 'name' => 'BISWA RANJAN SAHOO'],
            ['pers_no' => '113', 'name' => 'PRIYADARSHI SHUBHAKANTA'],
            ['pers_no' => '114', 'name' => 'PRIYABRATA SAHOO'],
            ['pers_no' => '115', 'name' => 'ARUN KUMAR NAIK'],
            ['pers_no' => '116', 'name' => 'SATYABRATA PANDAB'],
            ['pers_no' => '117', 'name' => 'SOUMYA RANJAN SAHOO'],
            ['pers_no' => '118', 'name' => 'JIBANJYOTI OJHA'],
            ['pers_no' => '119', 'name' => 'JAGANNATH MAHALIK'],
            ['pers_no' => '121', 'name' => 'ANIL PRADHAN'],
            ['pers_no' => '122', 'name' => 'PRANAB KUMAR CHOWDHURY'],
            ['pers_no' => '123', 'name' => 'MANANJAYA NAYAK'],
            ['pers_no' => '124', 'name' => 'LOKINATH CHOPADI'],
            ['pers_no' => '125', 'name' => 'PINKU MAJHI'],
            ['pers_no' => '126', 'name' => 'DIBYA JYOTI JENA'],
            ['pers_no' => '128', 'name' => 'LALIT KUMAR DEHURY'],
            ['pers_no' => '129', 'name' => 'BIPIN BIHARI JENA'],
            ['pers_no' => '130', 'name' => 'SATYA PRAKASH MISHRA'],
            ['pers_no' => '131', 'name' => 'RAJ KUMAR SETHY'],
            ['pers_no' => '132', 'name' => 'SAKILA MARANDI'],
            ['pers_no' => '133', 'name' => 'K. VINOD KUMAR'],
            ['pers_no' => '134', 'name' => 'RABINDRA NATH SOREN'],
            ['pers_no' => '135', 'name' => 'BIJAYEELAXMI PANDA'],
            ['pers_no' => '136', 'name' => 'SUDHANSHU SEKHAR SETHY'],
            ['pers_no' => '137', 'name' => 'PALLAV KUMAR NAYAK'],
            ['pers_no' => '138', 'name' => 'KIRAN KUMAR SHINDE'],
            ['pers_no' => '139', 'name' => 'SHIV SHANKAR KUMAR PRASAD'],
            ['pers_no' => '140', 'name' => 'DIPAK KUMAR BEHERA'],
            ['pers_no' => '141', 'name' => 'RITU MAITY'],
            ['pers_no' => '142', 'name' => 'SUBHASHREE PRIYADARSHINI MALLIK'],
            ['pers_no' => '143', 'name' => 'RANJAN KUMAR SETHY'],
            ['pers_no' => '144', 'name' => 'SUBARNA BARAL'],
            ['pers_no' => '145', 'name' => 'SUDHANSHU KIRTI RANJAN SWAIN'],
            ['pers_no' => '146', 'name' => 'ABINASH SWAIN'],
            ['pers_no' => '147', 'name' => 'SOUMYA RANJAN DAS'],
        ];

        foreach ($employees as $empData) {
            $email = strtolower(str_replace([' ', '-', '/'], '', $empData['pers_no'])) . '@cttc.edu.in';
            
            $user = User::where('email', $email)->orWhere('username', $empData['pers_no'])->first();
            
            if (!$user) {
                $user = User::create([
                    'name' => $empData['name'],
                    'email' => $email,
                    'username' => $empData['pers_no'],
                    'password' => $password,
                ]);
            } else {
                $user->update([
                    'name' => $empData['name'],
                    'username' => $empData['pers_no'],
                ]);
            }

            Employee::updateOrCreate(
                ['employee_id' => $empData['pers_no']],
                [
                    'user_id' => $user->id,
                    'joining_date' => now(),
                    'status' => 'active',
                ]
            );
        }
    }
}
