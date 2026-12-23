<?php
namespace App\Integrations\Sheets;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Creates a real Google spreadsheet with a service-account JWT (no client library required). */
class GoogleSheetsExporter implements SheetsExporter
{
 public function export(string $title,array $rows,?string $shareWithEmail=null):string
 {
  $file=config('vendigo.google_service_account_json');$path=str_starts_with($file,'/')?$file:storage_path('app/'.ltrim(str_replace('storage/app/','',$file),'/'));
  if(!is_file($path))throw new RuntimeException('Google service-account JSON was not found at '.$path);
  $sa=json_decode(file_get_contents($path),true);if(empty($sa['client_email'])||empty($sa['private_key']))throw new RuntimeException('Google service-account JSON is invalid.');
  $now=time();$enc=fn($v)=>rtrim(strtr(base64_encode($v),'+/','-_'),'=');$head=$enc(json_encode(['alg'=>'RS256','typ'=>'JWT']));$claim=$enc(json_encode(['iss'=>$sa['client_email'],'scope'=>'https://www.googleapis.com/auth/spreadsheets https://www.googleapis.com/auth/drive.file','aud'=>'https://oauth2.googleapis.com/token','iat'=>$now,'exp'=>$now+3600]));$unsigned=$head.'.'.$claim;
  if(!openssl_sign($unsigned,$signature,$sa['private_key'],OPENSSL_ALGO_SHA256))throw new RuntimeException('Could not sign Google authorization token.');
  $jwt=$unsigned.'.'.$enc($signature);
  $token=Http::asForm()->post('https://oauth2.googleapis.com/token',['grant_type'=>'urn:ietf:params:oauth:grant-type:jwt-bearer','assertion'=>$jwt])->throw()->json('access_token');
  if(!$token)throw new RuntimeException('Google did not return an access token.');
  $http=Http::withToken($token)->acceptJson();
  $sheet=$http->post('https://sheets.googleapis.com/v4/spreadsheets',['properties'=>['title'=>$title]])->throw()->json();$id=$sheet['spreadsheetId']??null;
  if(!$id)throw new RuntimeException('Google did not return a spreadsheet ID.');
  $http->put('https://sheets.googleapis.com/v4/spreadsheets/'.$id.'/values/'.rawurlencode('Sheet1!A1').'?valueInputOption=USER_ENTERED',['majorDimension'=>'ROWS','values'=>$rows])->throw();
  if($shareWithEmail){$http->post('https://www.googleapis.com/drive/v3/files/'.$id.'/permissions',['type'=>'user','role'=>'reader','emailAddress'=>$shareWithEmail])->throw();}
  return 'https://docs.google.com/spreadsheets/d/'.$id.'/edit';
 }
}
