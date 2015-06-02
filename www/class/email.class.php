<?php

function verifPreprod(){
	return (strpos($_SERVER["HTTP_HOST"], "test.") !== false) ? true : false;
}

// fonction existante dans connect
/**function verifDev(){
	return (strrpos($_SERVER["HTTP_HOST"], ".axn") == (strlen($_SERVER["HTTP_HOST"])-4) || strrpos($_SERVER["HTTP_HOST"], ".local") == (strlen($_SERVER["HTTP_HOST"])-6)) ? true : false ;
}*/

class email {
	private $envoi_mail		= true;
	protected $recipientlist 	= array();
	private $recipient;
	private $subject;
	private $hfrom;
	private $headers;
	private $hbcc;
	private $hcc;
	private $Xsender;
	private $ErrorsTo;
	private $XMailer 		= 'PHP';
	private $XPriority 		= 3;
	private $set_mode		='php';
	private $text;
	private $html;
	private $attachement;
	private $htmlattachement;
	private $body;
	private $error_log;
	private $connect;
	private $B1B			= "----=_001";
	private $B2B 			= "----=_002";
	private $B3B 			= "----=_003";
	private $http_host     = NULL;
	private $envoi_unique_for_multiple_recipients = false;

	
	/**
	 * Constructeur de l'objet
	 **/
	public function __construct()
	{
		$this->attachement = array();
		$this->htmlattachement = array();
		
		// Affecte le http_host
        $this->setHttpHost($_SERVER["HTTP_HOST"]);
	}
	
	/**
	 * Par default, un mail est envoyé à chaque expéditeur. 
	 * En indiquant à la méthode à true, un seul envoi est fait, même s'il y a plusieurs destinataires
	 * @param bool $bool
	 * @return email
	 */
	public function setEnvoiUniqueForMultipleRecipients($bool)
	{
	    $this->envoi_unique_for_multiple_recipients = $bool;
        return $this;	    
	}
	
    /**
     * Affecte le http_host pour tous les fichiers/liens relatifs
     * @param string $httpHost
     * @return $this
     */
    public function setHttpHost($httpHost)
    {
        $this->http_host = ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == 'on') ? 'https://' : 'http://').str_replace(array('http://', 'https://'), '', $httpHost);
        return $this;
    }
    
	/**
	 * Set du html du mail
	 **/
	public function setHtml($html)
	{
        // Désencodage du corps
        $html = html_entity_decode($html, ENT_QUOTES, 'UTF-8');
        
        // les attachements html
        $test         = array('src=', 'href=');
        $test_dossier = array('dyn', 'img');
        foreach($test as $a_tester){
            foreach($test_dossier as $a_tester_dossier){
                preg_match_all('|'.$a_tester.'"/'.$a_tester_dossier.'/([^"]+?)"|', $html, $trouve);
                if (isset($trouve[0])){
                    foreach($trouve[0] as $key => $value){
                        $html = str_replace($value, $a_tester.'"'.$this->http_host.str_replace(array($a_tester, '"'), "", $value).'"', $html);
                    }
                }
            }
        }
        
        // Affecte le HTML
		$this->html = $html;
	}
	
	/**
	 * Set du text du mail
	 **/
	public function setText($text)
	{
		$this->text = $this->CleanMailDataString($text);
	}
	
	private function checkaddress($address)
	{
		//if (preg_match("`[0-9a-zA-Z\.\-_]+@[0-9a-zA-z\-]{3,}\.[a-z]{2,4}`" , $address)){
		//if (preg_match('`([[:alnum:]]([-_.]?[[:alnum:]])*@[[:alnum:]]([-_.]?[[:alnum:]])*\.([a-z]{2,4}))`', $address)){
		if (preg_match("#^[\w.-]+@[\w.-]+\.[a-zA-Z]{2,6}$#" , $address)){
			return true;
		} else {
			$this->error_log("l'adresse $address est invalide");
			return false;
		}
	}
	
	private function checkname($name)
	{
		if (preg_match("`[0-9a-zA-Z\.\-_ ]*`" , $name )){
			return true;
		} else {
			$this->error_log(" le pseudo $name est invalide\n");
			return false;
		}
	}
	
	private function makenameplusaddress($address,$name)
	{
		if (!$this->checkaddress($address)) return false;
		if (!$this->checkname($name)) return false;
		if (empty($name)){
			return $address;
		} else {
			//$tmp=$name." <".$address.">";
			$tmp="=?UTF-8?B?".base64_encode($name)."?= <".$address.">";
			return $tmp;
		}
	}
	
	public function addrecipient($newrecipient,$name='')
	{
		$tmp=$this->makenameplusaddress($newrecipient,$name);
		if (!$tmp){
			$this->error_log(" To: error");
			return false;
		}
		$this->recipientlist[$newrecipient] = array('mail'=>$newrecipient, 'nameplusmail' => $tmp);
		return true;
	}
	
	public function addbcc($bcc,$name='')
	{
		$tmp=$this->makenameplusaddress($bcc,$name);
		if (!$tmp){
			$this->error_log(" Bcc: error");
			return false;
		}
		if (!empty($this->hbcc)) $this->hbcc.= ",";
		$this->hbcc.= $tmp;
		return true;
	}
	
	public function addcc($cc,$name='')
	{
		$tmp=$this->makenameplusaddress($cc,$name);
		if (!$tmp){
			$this->error_log(" Cc: error\n");
			return false;
		}
		if (!empty($this->hcc)) $this->hcc.= ",";
		$this->hcc.= $tmp;
		return true;
	}
	
	public function addsubject($subject)
	{
		if (!empty($subject)) $this->subject = '=?UTF-8?B?'.base64_encode($subject).'?=';
	}
	
	public function addfrom($from,$name='')
	{
		$tmp=$this->makenameplusaddress($from,$name);
		if (!$tmp){
			$this->error_log(" From: error");
			return false;
		}
		$this->hfrom = $tmp;
		return true;
	}
	
	public function addreturnpath($return)
	{
		$tmp=$this->makenameplusaddress($return,'');
		if (!$tmp){
			$this->error_log(" Return-Path: error");
			return false;
		}
		$this->returnpath = $return;
		return true;
	}
	
	public function addreplyto($replyto)
	{
		$tmp=$this->makenameplusaddress($replyto,'');
		if (!$tmp){
			$this->error_log(" Reply-To: error");
			return false;
		}
		$this->replyto = $tmp;
		return true;
	}
	
	/**
	 * Attache un fichier en pièce jointe
	 * @param string $filename
	 * @return $this
	 */
	public function addattachement($filename)
	{
		array_push($this->attachement, array('filename' => $filename));
		return $this;
	}
	
	/**
	 * Attache un fichier en pièce jointe avec le cid (pour l'utiliser dans le corps HTML du mail)
	 * @param string $filename
	 * @param string $cid
	 * @param string $contenttype
	 * @return $this
	 */
	public function addhtmlattachement($filename,$cid='',$contenttype='')
	{
		array_push(
			$this->htmlattachement,
			array(
				'filename'=>$filename,
				'cid'=>$cid ,
				'contenttype'=>$contenttype
			)
		);
		return $this;
	}
	
	/**
	* Attacher un fichier binaire en pièce jointe
	* @param string nom du fichier
	* @param string contenu binaire du fichier
	* @return $this
	*/
	public function addbinattachement($filename, $source)
	{
		array_push($this->attachement , array('filename'=>$filename, 'source'=>$source));
		return $this;
	}
	
	private function writeattachement(&$attachement,$B)
	{
		$message = '';
		if (!empty($attachement)){
			foreach($attachement as $AttmFile){
				$patharray = explode("/", $AttmFile['filename']);
				$FileName = $patharray[count($patharray)-1];
				$message .= "\n--".$B."\n";
				if (!empty($AttmFile['cid'])) {
					$message .= "Content-Type: {$AttmFile['contenttype']};\n name=\"".$FileName."\"\n";
					$message .= "Content-Transfer-Encoding: base64\n";
					$message .= "Content-ID: <{$AttmFile['cid']}>\n";
					$message .= "Content-Disposition: inline;\n filename=\"".$FileName."\"\n\n";
				} else {
					$message .= "Content-Type: application/octetstream;\n name=\"".$FileName."\"\n";
					$message .= "Content-Transfer-Encoding: base64\n";
					$message .= "Content-Disposition: attachment;\n filename=\"".$FileName."\"\n\n";
				}
				
                if (!isset($AttmFile['source'])){
                    $fd=fopen ($AttmFile['filename'], "rb");
                    $FileContent = stream_get_contents($fd);
                    fclose ($fd);
                } else {
                    $FileContent = $AttmFile['source'];                 
                }
                
				$FileContent = chunk_split(base64_encode($FileContent));
				$message .= $FileContent;
				$message .= "\n\n";
			}
			$message .= "\n--".$B."--\n";
		}
		return $message;
	}
	
	private function BodyLineWrap($Value)
	{
		return $Value;
	}
	
	private function makebody()
	{
		$message='';
		if (!$this->html && $this->text && !empty($this->attachement)){
			//Messages start with text/html alternatives in OB
			$message ="This is a multi-part message in MIME format.\n";
			$message.="\n--".$this->B1B."\n";
			$message.="Content-Type: text/plain; charset=utf-8\n";
			$message.="Content-Transfer-Encoding: quoted-printable\n\n";
			// plaintext goes here
			$message.=$this->BodyLineWrap($this->text)."\n\n";
			$message.=$this->writeattachement($this->attachement,$this->B1B);
		} elseif (!$this->html && $this->text && empty($this->attachement)){
			// plaintext goes here
			$message.=$this->BodyLineWrap($this->text)."\n\n";
		} elseif ($this->html){
			//Messages start with text/html alternatives in OB
			$message ="This is a multi-part message in MIME format.\n";
			$message.="\n--".$this->B1B."\n";
			$message.="Content-Type: multipart/related;\n\t boundary=\"".$this->B2B."\"\n\n";
			//plaintext section
			$message.="\n--".$this->B2B."\n";
			$message.="Content-Type: multipart/alternative;\n\t boundary=\"".$this->B3B."\"\n\n";
			//plaintext section
			$message.="\n--".$this->B3B."\n";
			$message.="Content-Type: text/plain; charset=\"utf-8\"\n";
			$message.="Content-Transfer-Encoding: quoted-printable\n\n";
			// plaintext goes here
			$message.=$this->BodyLineWrap((!$this->text) ? "Mail au format HTML uniquement. Merci de lire cet e-mail en mode HTML." : $this->text)."\n\n";
			// html section
			$message.="\n--".$this->B3B."\n";
			$message.="Content-Type: text/html; charset=\"utf-8\"\n";
			$message.="Content-Transfer-Encoding: base64\n\n";
			// html goes here
			$message.=chunk_split(base64_encode($this->html))."\n\n";
			// end of text
			$message.="\n--".$this->B3B."--\n";
			// attachments html
			if (empty($this->htmlattachement)) {
				$message.="\n--".$this->B2B."--\n";
			} else {
				$message.=$this->writeattachement($this->htmlattachement,$this->B2B);
			}
			
			// attachments
			if (empty($this->attachement)) {
				$message.="\n--".$this->B1B."--\n";
			} else {
				$message.=$this->writeattachement($this->attachement,$this->B1B);
			}
		}
		
		$this->body = $message;
				
		return $message;
	}
	
	// Mail Headers Methods
	private function MakeHeaderField($Field,$Value)
	{
        return wordwrap($Field.": ".$Value, 78, "\n ")."\n";
	}
	
	private function AddField2Header($Field,$Value)
	{
		$this->headers .= $this->MakeHeaderField($Field,$Value);
	}
	
	private function makeheader()
	{
		$this->headers = '';
	
		if (empty($this->recipientlist) && $this->envoi_mail){
			$this->error_log("destinataire manquant");
			return false;
		}
//		else { $this->AddField2Header("To",$this->recipient); }
		
		if (empty($this->subject) && $this->envoi_mail){
			$this->error_log("sujet manquant");
			return false; 
		} else {
			if ($this->set_mode!='php'){
				$this->AddField2Header("Subject", $this->subject);
			}
		}
		
		
		# Date: Mon, 03 Nov 2003 20:48:06 +0100
		$this->AddField2Header("Date", date ('r'));
		
		if (!empty($this->Xsender)){
			$this->AddField2Header("X-Sender",$this->Xsender);
		} else {
			$this->AddField2Header("X-Sender",$this->hfrom);
		}
		
		if (!empty($this->ErrorsTo)){
			$this->AddField2Header("Errors-To",$this->ErrorsTo);
		} else {
			$this->AddField2Header("Errors-To",$this->hfrom);
		}
		
		if (!empty($this->XMailer)){
			$this->AddField2Header("X-Mailer",$this->XMailer);
		}
		
		if (!empty($this->XPriority)){
			$this->AddField2Header("X-Priority",$this->XPriority);
		}
		
		if (!empty($this->hfrom)){
			$this->AddField2Header("From",$this->hfrom);
		}
		
		if (!empty($this->returnpath)){
			$this->AddField2Header("Return-Path",$this->returnpath);
		}
		
		if (!empty($this->replyto)){
			$this->AddField2Header("Reply-To",$this->replyto);
		}
		
		$this->headers .="MIME-Version: 1.0\n";
		
		if (!$this->html && $this->text && !empty($this->attachement)){		
			$this->headers .= "Content-Type: multipart/mixed;\n\t boundary=\"".$this->B1B."\"\n";
		} elseif (!$this->html && $this->text && empty($this->attachement)){	
			$this->headers .="Content-Type: text/plain; charset=utf-8; format=flowed\n";
			$this->headers .="Content-Transfer-Encoding: 7bit\n";
		} elseif ($this->html){			
			if (!$this->text ){
				$this->text="Mail au format HTML uniquement. Merci de lire cet e-mail en mode HTML.";
			}
			$this->headers .="Content-Type: multipart/mixed;\n\t boundary=\"".$this->B1B."\"\n";
		}
		
		if (!empty($this->hcc)) $this->AddField2Header("Cc",$this->hcc);
		if (!empty($this->hbcc)) $this->AddField2Header("Bcc",$this->hbcc);
		
		return $this->headers;
	}
	
	/**
	 * Envoi le mail
	 * @param bool $envoyer_destinataires_reel_preprod : default = false => Sur la plateforme de test et de dev, les mails sont envoyés à AXN. Passer ce paramètre à TRUE si vous voulez forcer l'envoi aux destinataires reels (uniquement en preprod)
	 * @return boolean
	 */
	public function sendmail($envoyer_destinataires_reel_preprod = false)
	{
		// Si on est en local ou en Preprod, alors envoi du mail à MAIL_ADMIN_LIBAXN
		if (verifDev() || (verifPreprod() && $envoyer_destinataires_reel_preprod === false)){
			$this->recipientlist = array();
            $this->addrecipient('developpement@axn.fr');
		}
		
		// Construction du mail puis envoi
		$this->makebody();
		$this->makeheader();
		switch($this->set_mode)	{
			case 'php' :
				$this->phpmail();
				break;
			case 'socket':
				$this->socketmailloop();
				break;
		}
		
		// Si erreur, envoie à AXN
        if ($this->error_log != ''){
            // $erreur = new Erreur();
            // $erreur -> setModeEnvoi('mail');
            // $erreur -> setTitreErreur('Erreurs Libaxn dans l\'objet Mail');
            // ob_start();
            // printr($this->error_log);
            // $content = ob_get_clean();
            // $erreur -> setErreur($content);
            // $erreur -> transmettreErreur();
			echo '<pre>';
			print_r($this->error_log);
			die();
            return false;
        } else {
           return true;
        }
	}
	
	/**
	 * Retourne la structure de l'email
	 * @return array
	 */
	public function structureEmail()
	{
		$this->envoi_mail = false;
		$this->makebody();
        $this->makeheader();
		return array('headers' => addslashes($this->headers), 'message' => addslashes($this->body));
	}
	
	// Mail send by PHPmail
	private function phpmail()
	{
	    // Mode 
	    if ($this->envoi_unique_for_multiple_recipients === false){
    		while (list($key, $to) = each($this->recipientlist)){
    			$this->recipient = $to['nameplusmail'];
    			if (!@mail($to['nameplusmail'], $this->subject, $this->body, $this->makeheader())){ 
                    $this->error_log("envoie vers {$to['nameplusmail']} echoué");
    			}
    		}
	    } else {
	        $to = array();
	        foreach($this->recipientlist as $key => $tab_mail){
	            $to[] = $tab_mail['nameplusmail'];
	        }
	        if (!@mail(implode(', ', $to), $this->subject, $this->body, $this->makeheader())){
	            $this->error_log("envoie vers {$to['nameplusmail']} echoué");
	        }
	    }
	}
	
	private function SocketStart()
	{
		if (!$this->connect = fsockopen (ini_get("SMTP"), ini_get("smtp_port"), $errno, $errstr, 30))  { 
            $this->error_log("Could not talk to the sendmail server!"); return false; 
        };
	    return fgets($this->connect, 1024);
	}
	
	private function SocketStop()
	{
	  	fclose($this->connect);
		return true;
	}
		
	private function SocketSend($in,$wait='')
	{
		fputs($this->connect, $in, strlen($in));
		echo "-"; flush();
		if(empty($wait)) {
			$rcv = fgets($this->connect, 1024);
			return $rcv;
		}
		return true;
	}
	
	private function socketmailstart()
	{
		$this->SocketStart();     		
		if (!isset($_SERVER['SERVER_NAME'])  || empty($_SERVER['SERVER_NAME'])) { $serv = 'unknown'; }
		else { $serv = $_SERVER['SERVER_NAME']; }
		$this->SocketSend("HELO $serv\n");
        }
        
	private function socketmailsend($to)
	{
		$this->recipient = $to;
		$this->error_log("Socket vers $to");
			
		$this->SocketSend("MAIL FROM:{$this->hfrom}\n" );
		$this->SocketSend("RCPT TO:$to\n" );
		$this->SocketSend("DATA\n" );	
		$this->SocketSend($this->CleanMailDataString($this->headers)."\n", 'NOWAIT' );	
		$this->SocketSend($this->CleanMailDataString($this->body)."\n", 'NOWAIT' );	
		$this->SocketSend(".\n" );
		$this->SocketSend("RSET\n" );
			
		$this->error_log("Fin de l'envoi vers $to");

		return true;        
    }
		
    private function socketmailstop()
	{      
		$this->SocketSend("QUIT\n");
	  	$this->SocketStop();
		return true;
	}
        
    private function socketmailloop()
	{
        $this->socketmailstart();
        while (list($key, $to) = each($this->recipientlist)) {
			$this->recipient = $to['mail'];
			$this->makeheader();
            $this->socketmailsend($to['mail']);
		}
        $this->socketmailstop();
    }

	private function error_log($msg='')
	{
		if(!empty($msg)) { 
				$this->error_log .= $msg . "\n--\n";
				return true; 
		}
		return " --- Error Log --- \n\n".$this->error_log;
	}
	
	private function CleanMailDataString($data)
	{
		$data = preg_replace("/([^\r]{1})\n/", "\\1\n", $data);
        $data = preg_replace("/\n\n/", "\n\n", $data);
        $data = preg_replace("/\n\./", "\n..", $data);
		return $data;
	}
	
	/**
	 * Destructeur de l'objet
	 **/
	public function __destruct()
	{
	}
}