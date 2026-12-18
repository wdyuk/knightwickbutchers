<?php
    //Put together by Ryan Hart 2016
    //Class to use the API provided by http://postcodes.io
    
    class Postcode{
        
        public function lookup($postcode){
            $jsonurl = "https://api.postcodes.io/postcodes/".rawurlencode($postcode);
            $json = $this->request($jsonurl);
            if (!is_string($json)) {
                return false;
            }
            $decoded = json_decode($json);
            if(is_object($decoded) && isset($decoded->status) && $decoded->status == 200){
                return $decoded->result;
            }
            else{
                return false;
            }
            return false;
        }
        public function bulkLookup($postcodes){
            $data_string = json_encode(array('postcodes' => $postcodes));
            $result = $this->request('https://api.postcodes.io/postcodes', 'POST', $data_string);
            $decoded = json_decode($result);
            if(is_object($decoded) && isset($decoded->status) && $decoded->status == 200){
                return $decoded->result;
            }
            else{
                return false;
            }
            return false;
        }
        public function nearestPostcodesFromLongLat($longitude, $latitude){
            $jsonurl = "https://api.postcodes.io/postcodes?lon=".$longitude."&lat=".$latitude;
            $json = $this->request($jsonurl);
            
            $decoded = json_decode($json);
            if($decoded->status == 200){
                return $decoded->result;
            }
            else{
                return false;
            }
            return false;
        }
        public function bulkReverseGeocoding($geolocations){
            $data_string = json_encode(array('geolocations' => $geolocations));
            $result = $this->request('https://api.postcodes.io/postcodes', 'POST', $data_string);
            $decoded = json_decode($result);
            if(is_object($decoded) && isset($decoded->status) && $decoded->status == 200){
                return $decoded->result;
            }
            else{
                return false;
            }
            return false;
        }
        public function random(){
            $jsonurl = "https://api.postcodes.io/random/postcodes/";
            $json = $this->request($jsonurl);
            
            $decoded = json_decode($json);
            if($decoded->status == 200){
                return $decoded->result;
            }
            else{
                return false;
            }
            return false;
        }
        public function validate($postcode){
            $jsonurl = "https://api.postcodes.io/postcodes/".$postcode."/validate";
            $json = $this->request($jsonurl);
            
            $decoded = json_decode($json);
            if($decoded->status == 200){
                if($decoded->result == 1){
                    return true;    
                }
                else{
                    return false;
                }
            }
            else{
                return false;
            }
            return false;
        }
        public function nearest($postcode){
            $jsonurl = "https://api.postcodes.io/postcodes/".$postcode."/nearest";
            $json = $this->request($jsonurl);
            
            $decoded = json_decode($json);
            if($decoded->status == 200){
                return $decoded->result;
            }
            else{
                return false;
            }
            return false;
        }
        public function partial($postcode){
            $jsonurl = "https://api.postcodes.io/postcodes/".$postcode."/autocomplete";
            $json = $this->request($jsonurl);
            
            $decoded = json_decode($json);
            if($decoded->status == 200){
                return $decoded->result;
            }
            else{
                return false;
            }
            return false;
        }
        public function query($postcode){
            $jsonurl = "https://api.postcodes.io/postcodes?q=".$postcode;
            $json = $this->request($jsonurl);
            
            $decoded = json_decode($json);
            if($decoded->status == 200){
                return $decoded->result;
            }
            else{
                return false;
            }
            return false;
        }
        public function lookupTerminated($postcode){
            $jsonurl = "https://api.postcodes.io/terminated_postcodes/".$postcode;
            $json = $this->request($jsonurl);
            
            $decoded = json_decode($json);
            if($decoded->status == 200){
                return $decoded->result;
            }
            else{
                return false;
            }
            return false;
        }
        public function lookupOutwardCode($code){
            $jsonurl = "https://api.postcodes.io/outcodes/".$code;
            $json = $this->request($jsonurl);
            
            $decoded = json_decode($json);
            if($decoded->status == 200){
                return $decoded->result;
            }
            else{
                return false;
            }
            return false;
        }
        public function nearestOutwardCode($code){
            $jsonurl = "https://api.postcodes.io/outcodes/".$code."/nearest";
            $json = $this->request($jsonurl);
            
            $decoded = json_decode($json);
            if($decoded->status == 200){
                return $decoded->result;
            }
            else{
                return false;
            }
            return false;
        }
        public function nearestOutwardCodeFromLongLat($longitude, $latitude){
            $jsonurl = "https://api.postcodes.io/outcodes?lon=".$longitude."&lat=".$latitude;
            $json = $this->request($jsonurl);
            
            $decoded = json_decode($json);
            if($decoded->status == 200){
                return $decoded->result;
            }
            else{
                return false;
            }
            return false;
        }
        public function distance($postcode1, $postcode2, $unit){
            //adapted from http://www.geodatasource.com/developers/php
            /*
                Units:
                M = Miles
                N = Nautical Miles
                K = Kilometers
            */
            $postcode1 = $this->lookup($postcode1);
            $postcode2 = $this->lookup($postcode2);
            
            if($postcode1 == null || $postcode2 == null){
                return false;
            }
            
            $theta = $postcode1->longitude - $postcode2->longitude;
            $dist = sin(deg2rad($postcode1->latitude)) * sin(deg2rad($postcode2->latitude)) +  cos(deg2rad($postcode1->latitude)) * cos(deg2rad($postcode2->latitude)) * cos(deg2rad($theta));
            $dist = acos($dist);
            $dist = rad2deg($dist);
            $miles = $dist * 60 * 1.1515;
            $unit = strtoupper($unit);
            
            if ($unit == "K") {
                return ($miles * 1.609344);
            } else if ($unit == "N") {
                return ($miles * 0.8684);
            } else {
                return $miles;
            }   
        }
        public function request($jsonurl, $method = 'GET', $body = null){
            $jsonurl = str_replace(' ', '%20', $jsonurl);

            if (function_exists('curl_init')) {
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $jsonurl);
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
                curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 10);

                if ($body !== null) {
                    curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
                }

                $response = curl_exec($ch);
                // curl_close() has been a no-op since PHP 8.0 and is
                // deprecated in PHP 8.5.
                if (PHP_VERSION_ID < 80500) {
                    curl_close($ch);
                }

                return $response;
            }

            // cURL is not installed on every shared PHP host. HTTPS streams
            // provide the same read-only API access used by checkout.
            $httpOptions = array(
                'method' => $method,
                'header' => "Content-Type: application/json\r\nAccept: application/json\r\n",
                'timeout' => 10,
                'ignore_errors' => true,
            );
            if ($body !== null) {
                $httpOptions['content'] = $body;
            }

            $context = stream_context_create(array('http' => $httpOptions));
            $response = @file_get_contents($jsonurl, false, $context);

            return ($response === false) ? null : $response;
        }
    }
?>
