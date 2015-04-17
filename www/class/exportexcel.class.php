<?php
/**
 * Classe générique d'export vers Excel
 * 
 * Utilise la classe PEAR Spreadsheet_Excel_Writer
 * Cette classe peut être étendue pour des stats plus spécifiques en surchargeant par exemple la méthode addWorksheet()
 * @link http://pear.php.net/manual/fr/package.fileformats.spreadsheet-excel-writer.php
 * 
 * formats Excel
 * @link http://www.openoffice.org/sc/excelfileformat.pdf page 174
 * @link http://img808.imageshack.us/img808/5599/formats.png
 * 
 * @todo totaux automatiques sur colonnes demandées (dans un tableau à la méthode addWorkshet ?)
 * @todo pouvoir changer les styles Excel (styles data ok, reste header et total)
 * 
 * @example /iloise/statistique_exportexcel_model.php
 * 
 * @author  Philippe MARTIN <developpement@axn.fr>
 * @created 2009-10-08
 * @revised 2010-11-05 : getFieldNamesSinceSql() + setNumLigneDepart() + setNumColDepart()
 * @revised 2010-11-08 : setStyleDataTableau()
 */

//require_once dirname(__FILE__).'/excel/excel.class.php';
require_once 'excel/excel.class.php';

class ExportExcel
{
    
    /**
     * Identifiant utilisateur connecté
     * @var integer
     */
    protected $idUser;
    
    /**
     * Syntaxe SQL pour les statistiques
     * @var string
     */
    protected $sql;
    
    /**
     * Données relatives aux statistiques
     * @var array
     */
    protected $data;
    
    /**
     * Classeur Excel : instance de Spreadsheet_Excel_Writer
     * @var object
     */
    protected $spreadsheet;
    
    /**
     * Numéro de la ligne où le fichier Excel commence
     * @var integer
     */
    protected $numLigneDepart = 0;
    
    /**
     * Numéro de la colonne où le fichier Excel commence
     * @var integer
     */
    protected $numColDepart = 0;
    
    /**
     * Styles des données pour chaque colonne 
     * @var array
     */
    protected $styleDataTableau = array();
    
    /**
     * Nom des feuilles du fichier (chaque nom doit être unique)
     * @var array
     */
    protected $worksheetNames = array();
    
    /**
     * Tableau d'entéte de la feuille courante
     * @var array
     */
    protected $worksheetHeader = array();
    
    /**
     * Tableau de titres de la feuille courante
     * @var array
     */
    protected $worksheetTitle = array();
    
    /**
     * Nom du fichier Excel téléchargable
     * @var string
     */
    protected $xlsFilename  = 'export.xls';
    
    /**
     * Chemin d'enregistrement du fichier Excel
     * @var string
     */
    protected $xlsPath      = 'export/';
    
    /**
     * Chemin complet du fichier Excel
     * @var string
     */
    protected $xlsFullPath;
    
    const STYLE_DATA_TEXT       = 0;
    const STYLE_DATA_INT        = 1;
    const STYLE_DATA_DECIMAL    = 2;
    const STYLE_DATA_EURO       = 3;
    const STYLE_DATA_DATE_FR    = 4;
    const STYLE_DATA_CODEPOSTAL = 5;
    const STYLE_DATA_PHONE      = 6;
    const STYLE_DATA_TIME       = 7;
    const STYLE_DATA_YEAR       = 8;
    const STYLE_DATA_CENTER     = 9;
    const STYLE_DATA_NUMTXT     = 10;
    const STYLE_DATA_DUREE      = 11;
    const STYLE_DATA_DATETIME   = 12;
    
    
    
    /**
     * CONSTRUCTEUR : initialise l'utilisateur
     * 
     * @return void
     */
    public function __construct()
    {
        $this->idUser = $_SESSION["auth_id_user"];
    }
    // /function __construct
    
    
    /**
     * Affecte le nom du fichier final
     * 
     * @param  string $filename
     * @return string
     */
    public function setXlsFilename($filename)
    {
        $this->xlsFilename = $filename;
        
        if (substr($this->xlsFilename, -4) != '.xls') {
            $this->xlsFilename .= '.xls';
        }
        
        return $this->xlsFilename;
    }
    // /function setXlsFilename
    
    
    /**
     * Affecte le chemin du fichier final
     * 
     * @param  string $path
     * @return string
     */
    public function setXlsPath($path)
    {
        $this->xlsPath = $path;
        
        return $this->xlsPath;
    }
    // /function setXlsPath
    
    
    /**
     * Affecte la requéte SQL à exécuter
     * 
     * @param  string $sql
     * @return string
     */
    public function setSql($sql)
    {
        $this->sql = $sql;
        
        $this->buildData();
        
        return $this->sql;
    }
    // /function setSql
    
	/**
     * Affecte les données à traiter
     * 
     * @param  array $data
     * @return string
     */
    public function setData($data)
    {
        $this->data = $data;
        
        return $this->data;
    }
    
    
    /**
     * Affecte l'entête de la feuille courante
     * 
     * @param  array $array
     * @return string
     */
    public function setWorksheetHeader($array)
    {
        
        if ($array == 'sql_as') {
            $array = $this->getFieldNamesSinceSql();
        }
        
        $this->worksheetHeader = $array;
        
        return $this->worksheetHeader;
    }
    // /function setWorksheetHeader
    
    /**
     * Affecte la ligne de départ de la feuille courante
     * 
     * @param  integer $num
     * @return integer
     */
    public function setNumLigneDepart($num)
    {
        $this->numLigneDepart = $num;
        
        return $this->numLigneDepart;
    }
    // /function setNumLigneDepart 

    /**
     * Affecte la colonne de départ de la feuille courante
     * 
     * @param  integer $num
     * @return integer
     */
    public function setNumColDepart($num)
    {
        $this->numColDepart = $num;
        
        return $this->numColDepart;
    }
    // /function setNumColDepart
    
    /**
     * Affecte les styles pour chaque colonne
     * 
     * @param  array $styles
     * @return array
     */
    public function setStyleDataTableau($styles)
    {
        $this->styleDataTableau = $styles;

        return $this->styleDataTableau;
    }
    // /function setStyleDataTableau
            
    /**
     * Affecte l'entête de la feuille courante
     * 
     * @param  array $array
     * @return string
     */
    public function addWorksheetTitle($title)
    {
        
        $this->worksheetTitle[] = $title;
        
        return $this->worksheetTitle;
    }
    // /function addWorksheetTitle
    
    
    /**
     * Crée l'entête du tableau depuis la requéte
     * principe :
     * 1. créer une vue temporaire depuis la requete
     * 2. boucler sur la structure de la requete (SHOW COLUMNS)
     * 3. supprimer la vue
     * 
     * @return array
     */
    public function getFieldNamesSinceSql()
    {
        if(!$this->sql) {
            //echo 'La requéte SQL n\'a pas été définie';
            return false;
        }

        //  Création de la vue temporaire depuis la requéte
        $view_name = "view_tmp"; 
        $sql_view = "CREATE VIEW ".$view_name." AS ".$this->sql." LIMIT 0";
        
        //  Si la vue existe, on la supprime
        mysql_query('DROP VIEW IF EXISTS '.$view_name);

        //  Création de la vue
        mysql_query($sql_view);

        //  Récupération des entêtes
        $header = array();
        $res = mysql_query("SHOW COLUMNS FROM ".$view_name);
        while ($data = mysql_fetch_assoc($res)){
            $header[] = $data["Field"];
        }
        
        //  On supprime la vue
        mysql_query('DROP VIEW IF EXISTS '.$view_name);
        return $header;
    }
    // /function getFieldNamesSinceSql
    
    
    /**
     * Retourne le tableau de données
     *
     * @return  array
     */
    public function getData()
    {
        //$this->buildData();

        return $this->data;
    }
    // /function getData
    
    
    /**
     * Initialise l'export
     * 
     * @return void
     */
    public function initSpreadsheet()
    {
        /*
        $this->getData();
        
        if (count($this->data) == 0) {
            return null;
        }
        */
        
        $this->xlsFullPath  = $this->xlsPath.$this->idUser.'-'.session_id().'.xls';
        $this->deleteUserXlsFiles();
        
        return $this->newSpreadsheet();
        
        //return $this->data;
    }
    // /function initSpreadsheet
    
    
    /**
     * Retourne le chemin complet du fichier généré
     * 
     * @return string
     */
    public function getXlsFullPath()
    {
        return $this->xlsFullPath;
    }
    // /function getXlsFullPath
    
    
    /**
     * Construit le jeu de données
     * 
     * @return  array
     */
    protected function buildData()
    {        
        if (!$this->sql) {
            //echo '<br>Pas de requéte SQL pour cette stat';
            throw new Exception("Aucune donnée.");
        }
        
        // formatage de l'éventuel message d'erreur
        $msg = '<br>'.highlight_string("<?php\n".$this->sql."\n ?>", true).'<br>';
        $msg .= __METHOD__.' L.'.__LINE__;
        // /formatage de l'éventuel message d'erreur
        
        $res    = mysql_query($this->sql) or die(mysql_error().$msg);
        
        $this->data = array();
        
        while ($data = mysql_fetch_assoc($res)) {
            $this->data[] = $data;
        }
        
        //$this->sqlChain[] = highlight_string("<?php \n".$this->sql."\n ? >", true);
        
        //$data_decode_utf8 = array_map('utf8_decode', $this->data);
        //$this->data = $data_decode_utf8;
        
        return $this->data;
    }
    // /function buildDatas
    
    
    /**
     * Créé l'instance de Spreadsheet_Excel_Writer et la place dans la propriété locale $spreadsheet
     * 
     * @return  object
     */
    protected function newSpreadsheet()
    {
        $this->spreadsheet = new Spreadsheet_Excel_Writer($this->xlsFullPath);
        $this->setXlsStyles();
        
        return $this->spreadsheet;
    }
    // /function newSpreadsheet
    
    
    /**
     * Ferme le classeur $spreadsheet
     *
     * @return  object
     */
    public function closeSpreadsheet()
    {
        $this->spreadsheet->close();
        unset($this->spreadsheet);
        
        return $this->spreadsheet;
    }
    // /function closeSpreadsheet
    
    
    /**
     * Supprime les fichiers d'export de l'utilisateur (fichiers Excel)
     * 
     */
    protected function deleteUserXlsFiles()
    {
        exec('rm ./'.$this->xlsPath.$this->idUser.'-*.xls');
    }
    // /function deleteUserFiles
    
    
    /**
     * Génére la feuille du classeur Excel
     *
     * @param   string $WorksheetName
     * @return  object
     */
    public function addWorksheet($worksheetName, $ajustColumnSize = true)
    {
        // création du tableau de données
        //$this->buildData();
        
        // définition du nom de la feuille
        if (in_array($worksheetName, $this->worksheetNames)) {
            //echo 'Le nom de feuille : <b><u>'.$worksheetName.'</u></b> est déjà utilisé dans ce classeur. Merci de choisir un autre nom';
            return false;
        }
        
        $this->worksheetNames[] = $worksheetName;
        // définition du nom de la feuille
        
        $worksheet = & $this->spreadsheet->addWorksheet($worksheetName);
        
        //$nbCols = count($this->worksheetHeader);

        // ajustement des colonnes au texte
        if ($ajustColumnSize === true) {
            $columnSizes = $this->ajustColumnSize();
            $i           = 0;
            foreach ($columnSizes as $column) {
                $worksheet->setColumn($this->numColDepart + $i, $this->numColDepart + $i, $column);
                $i++;
            }
        }
        // ajustement des colonnes au texte
        
        $numLigne = $this->numLigneDepart;
        $numCol   = $this->numColDepart;
        
        // Entete feuille : titre(s)
        if (count($this->worksheetTitle) > 0) {
            foreach ($this->worksheetTitle as $title) {
                $worksheet->write($numLigne, $numCol, $title, $this->xlsStylePeriode);
                $numLigne++;
            }
            
            $numLigne++;
        }
        
        // Entete feuille : titre(s)
        //printr($this->worksheetHeader); die();
        // Entete colonne tableau
        if (count($this->worksheetHeader) > 0) {
            foreach ($this->worksheetHeader as $element_header) {
                if(is_array($element_header) & count($element_header)>0){
                    $numLigne++;
                    foreach ($element_header as $header) {
                        $style_header = $this->xlsStyleEnteteTableau1;
                        if(empty($header) && !is_numeric($header)) $style_header = '';
                        $worksheet->write($numLigne, $numCol, $header, $style_header);
                        $numCol++;
                    }
                    $numCol   = $this->numColDepart;
                }else{
                    $worksheet->write($numLigne, $numCol, $element_header, $this->xlsStyleEnteteTableau1);
                    $numCol++;
                }
            }
        }
        // /Entete colonne tableau
        
        // Données Tableau
        //$this->plageTotalDebut  = $numLigne + 1;
        $numLigne               = $this->worksheetWriteDatas($worksheet, $this->data, ++$numLigne);
        
        /*
        // Total
        $this->plageTotalFin    = $numLigne - 1;
        $worksheet              = $this->worksheetWriteLigneTotal($worksheet, $numLigne);
        */
        
        // vidage des titres pour l'éventuelle feuille suivante
        $this->worksheetTitle = array();

        //  RAZ des styles, col et ligne de départ pour l'éventuelle feuille suivante
        $this->styleDataTableau = array();
        $this->numColDepart = 0;
        $this->numLigneDepart = 0;
        
        return $worksheet;
    }
    // /function addWorksheetProduits
    
    
    /**
     * écrit dans la feuille du classeur Excel les lignes de données
     *
     * @param   object  $worksheet
     * @param   array   $datas
     * @param   integer $numLigne
     * @return  integer
     */
    protected function worksheetWriteDatas($worksheet, $datas, $numLigne)
    {
        // nouvelle ligne
        foreach($datas as $i => $data) {
            $numcol = $this->numColDepart;
            
            // nouvelle cellule dans la ligne 
            $indexStyle = 1; // style par defaut
            foreach ($data as $champ) {
            	
            	// Si un style a été défini pour cette colonne, celui ci devient le style par defaut
            	if(isset($this->styleDataTableau[($numcol+1) - $this->numColDepart])){
                    $indexStyle = $this->styleDataTableau[($numcol+1) - $this->numColDepart];
            	} else {
            	    $indexStyle = self::STYLE_DATA_TEXT; // style par defaut
            	}
            	
            	/*if ($indexStyle == 2) {
            	    $worksheet->writeNumber($numLigne, $numcol, $champ);
            	} else {
                    $worksheet->write($numLigne, $numcol, $champ, $this->xlsStyleDataTableau[$indexStyle]);
            	}*/
            	$worksheet->write($numLigne, $numcol, $champ, $this->xlsStyleDataTableau[$indexStyle]);
                $numcol++;
            }
            // /nouvelle cellule dans la ligne

            $numLigne++;
        }
        // /nouvelle ligne

        return $numLigne;
    }
    // /function worksheetWriteDatas
    
    
    /**
     * Retourne un tableau de tailles des colonnes pour l'ajustement automatique
     * 
     * @var     $sizeMin    Largeur de colonne minimum
     * @var     $sizeMax    Largeur de colonne maximum
     * @var     $facteur    Facteur à multiplier au nombre de caractères
     * @return  array
     * @TODO gérer les entêtes multiples (si entête est un tableau)
     */
    public function ajustColumnSize()
    {
        $worksheetHeaderSizes = array();
        
        if(is_array($this->worksheetHeader[0])) return $worksheetHeaderSizes; // Evitement cf TODO
        
        $sizeMin = '10.71';
        $sizeMax = '150';
        $facteur = 1.2;
        
        // boucle sur toutes les données
        foreach ($this->data as $i => $data) {
            $j = 0;
            foreach ($data as $champ) {
                $len = strlen($champ) * $facteur;
                
                if (isset($worksheetHeaderSizes[$this->worksheetHeader[$j]])) {     // la valeur existe
                    if ($worksheetHeaderSizes[$this->worksheetHeader[$j]] < $len) {     // la valeur existante est-elle inférieure à la taille nécessaire ?
                        $worksheetHeaderSizes[$this->worksheetHeader[$j]] = $len;
                    }
                } else {
                    $worksheetHeaderSizes[$this->worksheetHeader[$j]] = $len;       // premiére fois que la valeur est passés
                }
                
                $j++;
            }
        }
        // /boucle sur toutes les données
        
        // réajuste les tailles dans l'échelle mini / maxi
        foreach ($worksheetHeaderSizes as $key => $value) {
            
            // réajuste également sur la longueur du texte de l'entête de la colonne
            $len = strlen($key) * $facteur;
            if ($worksheetHeaderSizes[$key] < $len) {
                $worksheetHeaderSizes[$key] = $len;
            }
            // /réajuste également sur la longueur du texte de l'entête de la colonne
            
            if ($worksheetHeaderSizes[$key] < $sizeMin) {
                $worksheetHeaderSizes[$key] = $sizeMin;
                continue;
            }
            if ($worksheetHeaderSizes[$key] > $sizeMax) {
                $worksheetHeaderSizes[$key] = $sizeMax;
            }
        }
        // /réajuste les tailles dans l'échelle mini / maxi
        
        //printr($worksheetHeaderSizes);
        return $worksheetHeaderSizes;
    }
    // /function ajustColumnSize
    

    
    /**
     * Génére les styles de formattage du fichier Excel
     * 
     * @return  object
     */
    protected function setXlsStyles()
    {
        $this->xlsStylePeriode = & $this->spreadsheet->addFormat();
        $this->xlsStylePeriode->setColor('black');
        $this->xlsStylePeriode->setSize(12);
        $this->xlsStylePeriode->setBold(TRUE);
        $this->xlsStylePeriode->setAlign('left');
        $this->xlsStylePeriode->setFgColor('white');
        $this->xlsStylePeriode->setBorder(0);
        $this->xlsStylePeriode->setBorderColor('white');
        $this->xlsStylePeriode->setPattern(0);
        
        $this->xlsStyleEnteteTableau1 = & $this->spreadsheet->addFormat();
        $this->xlsStyleEnteteTableau1->setColor('black');
        $this->xlsStyleEnteteTableau1->setSize(10);
        $this->xlsStyleEnteteTableau1->setBold(FALSE);
        $this->xlsStyleEnteteTableau1->setAlign('center');
        $this->xlsStyleEnteteTableau1->setFgColor('yellow');
        $this->xlsStyleEnteteTableau1->setBorder(1);
        $this->xlsStyleEnteteTableau1->setBorderColor('black');
        $this->xlsStyleEnteteTableau1->setPattern(1);
        
        $this->xlsStyleEnteteTableau2 = & $this->spreadsheet->addFormat();
        $this->xlsStyleEnteteTableau2->setColor('black');
        $this->xlsStyleEnteteTableau2->setSize(10);
        $this->xlsStyleEnteteTableau2->setBold(FALSE);
        $this->xlsStyleEnteteTableau2->setAlign('center');
        $this->xlsStyleEnteteTableau2->setFgColor('white');
        $this->xlsStyleEnteteTableau2->setBorder(1);
        $this->xlsStyleEnteteTableau2->setBorderColor('black');
        $this->xlsStyleEnteteTableau2->setPattern(1);
        
        
        $i = 0; // 0 : texte standard
        $this->xlsStyleDataTableau[$i] = & $this->spreadsheet->addFormat();
        $this->xlsStyleDataTableau[$i]->setColor('black');
        $this->xlsStyleDataTableau[$i]->setSize(10);
        $this->xlsStyleDataTableau[$i]->setBold(FALSE);
        $this->xlsStyleDataTableau[$i]->setAlign('left');
        $this->xlsStyleDataTableau[$i]->setFgColor('white');
        $this->xlsStyleDataTableau[$i]->setBorder(1);
        $this->xlsStyleDataTableau[$i]->setBorderColor('black');
        $this->xlsStyleDataTableau[$i]->setPattern(0);
        $this->xlsStyleDataTableau[$i]->setTextWrap();
        
        $i++;   // 1 : entier
        $this->xlsStyleDataTableau[$i] = & $this->spreadsheet->addFormat();
        $this->xlsStyleDataTableau[$i]->setColor('black');
        $this->xlsStyleDataTableau[$i]->setSize(10);
        $this->xlsStyleDataTableau[$i]->setBold(FALSE);
        $this->xlsStyleDataTableau[$i]->setNumFormat('# ##0');
        $this->xlsStyleDataTableau[$i]->setAlign('right');
        $this->xlsStyleDataTableau[$i]->setFgColor('white');
        $this->xlsStyleDataTableau[$i]->setBorder(1);
        $this->xlsStyleDataTableau[$i]->setBorderColor('black');
        $this->xlsStyleDataTableau[$i]->setPattern(0);
        $this->xlsStyleDataTableau[$i]->setTextWrap();
        
        $i++;   // 2 : décimal
        $this->xlsStyleDataTableau[$i] = & $this->spreadsheet->addFormat();
        $this->xlsStyleDataTableau[$i]->setColor('black');
        $this->xlsStyleDataTableau[$i]->setSize(10);
        $this->xlsStyleDataTableau[$i]->setBold(FALSE);
        $this->xlsStyleDataTableau[$i]->setNumFormat('# ##0.00');
        $this->xlsStyleDataTableau[$i]->setAlign('right');
        $this->xlsStyleDataTableau[$i]->setFgColor('white');
        $this->xlsStyleDataTableau[$i]->setBorder(1);
        $this->xlsStyleDataTableau[$i]->setBorderColor('black');
        $this->xlsStyleDataTableau[$i]->setPattern(0);
        
        $i++;   // 3 : euro
        $this->xlsStyleDataTableau[$i] = & $this->spreadsheet->addFormat();
        $this->xlsStyleDataTableau[$i]->setColor('black');
        $this->xlsStyleDataTableau[$i]->setSize(10);
        $this->xlsStyleDataTableau[$i]->setBold(FALSE);
        $this->xlsStyleDataTableau[$i]->setNumFormat('# ##0.00 €');
        $this->xlsStyleDataTableau[$i]->setAlign('right');
        $this->xlsStyleDataTableau[$i]->setFgColor('white');
        $this->xlsStyleDataTableau[$i]->setBorder(1);
        $this->xlsStyleDataTableau[$i]->setBorderColor('black');
        $this->xlsStyleDataTableau[$i]->setPattern(0);
        
        $i++;   // 4 : date
        $this->xlsStyleDataTableau[$i] = & $this->spreadsheet->addFormat();
        $this->xlsStyleDataTableau[$i]->setColor('black');
        $this->xlsStyleDataTableau[$i]->setSize(10);
        $this->xlsStyleDataTableau[$i]->setBold(FALSE);
        $this->xlsStyleDataTableau[$i]->setNumFormat('dd/mm/yyyy');
        $this->xlsStyleDataTableau[$i]->setAlign('center');
        $this->xlsStyleDataTableau[$i]->setFgColor('white');
        $this->xlsStyleDataTableau[$i]->setBorder(1);
        $this->xlsStyleDataTableau[$i]->setBorderColor('black');
        $this->xlsStyleDataTableau[$i]->setPattern(0);
        
        $i++;   // 5 : code postal
        $this->xlsStyleDataTableau[$i] = & $this->spreadsheet->addFormat();
        $this->xlsStyleDataTableau[$i]->setColor('black');
        $this->xlsStyleDataTableau[$i]->setSize(10);
        $this->xlsStyleDataTableau[$i]->setBold(FALSE);
        $this->xlsStyleDataTableau[$i]->setNumFormat('00000');
        $this->xlsStyleDataTableau[$i]->setAlign('right');
        $this->xlsStyleDataTableau[$i]->setFgColor('white');
        $this->xlsStyleDataTableau[$i]->setBorder(1);
        $this->xlsStyleDataTableau[$i]->setBorderColor('black');
        $this->xlsStyleDataTableau[$i]->setPattern(0);
        
        $i++;   // 6 : téléphone
        $this->xlsStyleDataTableau[$i] = & $this->spreadsheet->addFormat();
        $this->xlsStyleDataTableau[$i]->setColor('black');
        $this->xlsStyleDataTableau[$i]->setSize(10);
        $this->xlsStyleDataTableau[$i]->setBold(FALSE);
        $this->xlsStyleDataTableau[$i]->setNumFormat('0000000000');
        $this->xlsStyleDataTableau[$i]->setAlign('right');
        $this->xlsStyleDataTableau[$i]->setFgColor('white');
        $this->xlsStyleDataTableau[$i]->setBorder(1);
        $this->xlsStyleDataTableau[$i]->setBorderColor('black');
        $this->xlsStyleDataTableau[$i]->setPattern(0);
        
        $i++;   // 7 : heure
        $this->xlsStyleDataTableau[$i] = & $this->spreadsheet->addFormat();
        $this->xlsStyleDataTableau[$i]->setColor('black');
        $this->xlsStyleDataTableau[$i]->setSize(10);
        $this->xlsStyleDataTableau[$i]->setBold(FALSE);
        $this->xlsStyleDataTableau[$i]->setNumFormat('hh:mm:ss');
        $this->xlsStyleDataTableau[$i]->setAlign('center');
        $this->xlsStyleDataTableau[$i]->setFgColor('white');
        $this->xlsStyleDataTableau[$i]->setBorder(1);
        $this->xlsStyleDataTableau[$i]->setBorderColor('black');
        $this->xlsStyleDataTableau[$i]->setPattern(0);
        
        $i++;   // 8 : année
        $this->xlsStyleDataTableau[$i] = & $this->spreadsheet->addFormat();
        $this->xlsStyleDataTableau[$i]->setColor('black');
        $this->xlsStyleDataTableau[$i]->setSize(10);
        $this->xlsStyleDataTableau[$i]->setBold(FALSE);
        $this->xlsStyleDataTableau[$i]->setNumFormat('#0');
        $this->xlsStyleDataTableau[$i]->setAlign('center');
        $this->xlsStyleDataTableau[$i]->setFgColor('white');
        $this->xlsStyleDataTableau[$i]->setBorder(1);
        $this->xlsStyleDataTableau[$i]->setBorderColor('black');
        $this->xlsStyleDataTableau[$i]->setPattern(0);
        
        $i++;   // 9 : texte centré
        $this->xlsStyleDataTableau[$i] = & $this->spreadsheet->addFormat();
        $this->xlsStyleDataTableau[$i]->setColor('black');
        $this->xlsStyleDataTableau[$i]->setSize(10);
        $this->xlsStyleDataTableau[$i]->setBold(FALSE);
        $this->xlsStyleDataTableau[$i]->setAlign('center');
        $this->xlsStyleDataTableau[$i]->setFgColor('white');
        $this->xlsStyleDataTableau[$i]->setBorder(1);
        $this->xlsStyleDataTableau[$i]->setBorderColor('black');
        $this->xlsStyleDataTableau[$i]->setPattern(0);
        $this->xlsStyleDataTableau[$i]->setTextWrap();
        
        $i++;   // 10 : numérique en texte (affiche les zéros devant)
        $this->xlsStyleDataTableau[$i] = & $this->spreadsheet->addFormat();
        $this->xlsStyleDataTableau[$i]->setColor('black');
        $this->xlsStyleDataTableau[$i]->setSize(10);
        $this->xlsStyleDataTableau[$i]->setBold(FALSE);
        $this->xlsStyleDataTableau[$i]->setNumFormat('@');
        $this->xlsStyleDataTableau[$i]->setAlign('left');
        $this->xlsStyleDataTableau[$i]->setFgColor('white');
        $this->xlsStyleDataTableau[$i]->setBorder(1);
        $this->xlsStyleDataTableau[$i]->setBorderColor('black');
        $this->xlsStyleDataTableau[$i]->setPattern(0);
        $this->xlsStyleDataTableau[$i]->setTextWrap();
        
        $i++;   // 11 : durée (heures:minutes:secondes) peut être > à 1 journée
        $this->xlsStyleDataTableau[$i] = & $this->spreadsheet->addFormat();
        $this->xlsStyleDataTableau[$i]->setColor('black');
        $this->xlsStyleDataTableau[$i]->setSize(10);
        $this->xlsStyleDataTableau[$i]->setBold(FALSE);
        $this->xlsStyleDataTableau[$i]->setNumFormat('[h]:mm:ss;@');
        //$this->xlsStyleDataTableau[$i]->setNumFormat('46'); // 46 20 21
        $this->xlsStyleDataTableau[$i]->setAlign('center');
        $this->xlsStyleDataTableau[$i]->setFgColor('white');
        $this->xlsStyleDataTableau[$i]->setBorder(1);
        $this->xlsStyleDataTableau[$i]->setBorderColor('black');
        $this->xlsStyleDataTableau[$i]->setPattern(0);
        
        $i++;   // 12 : datetime
        $this->xlsStyleDataTableau[$i] = & $this->spreadsheet->addFormat();
        $this->xlsStyleDataTableau[$i]->setColor('black');
        $this->xlsStyleDataTableau[$i]->setSize(10);
        $this->xlsStyleDataTableau[$i]->setBold(FALSE);
        $this->xlsStyleDataTableau[$i]->setNumFormat('dd/mm/yyyy hh:mm:ss');
        $this->xlsStyleDataTableau[$i]->setAlign('center');
        $this->xlsStyleDataTableau[$i]->setFgColor('white');
        $this->xlsStyleDataTableau[$i]->setBorder(1);
        $this->xlsStyleDataTableau[$i]->setBorderColor('black');
        $this->xlsStyleDataTableau[$i]->setPattern(0);
        
        
        $this->xlsStyleTotalTableau[1] = & $this->spreadsheet->addFormat();
        $this->xlsStyleTotalTableau[1]->setColor('black');
        $this->xlsStyleTotalTableau[1]->setSize(10);
        $this->xlsStyleTotalTableau[1]->setBold(true);
        $this->xlsStyleTotalTableau[1]->setAlign('left');
        $this->xlsStyleTotalTableau[1]->setFgColor('yellow');
        $this->xlsStyleTotalTableau[1]->setBorder(1);
        $this->xlsStyleTotalTableau[1]->setBorderColor('black');
        $this->xlsStyleTotalTableau[1]->setPattern(0);
        
        $this->xlsStyleTotalTableau[2] = & $this->spreadsheet->addFormat();
        $this->xlsStyleTotalTableau[2]->setColor('black');
        $this->xlsStyleTotalTableau[2]->setSize(10);
        $this->xlsStyleTotalTableau[2]->setBold(true);
        $this->xlsStyleTotalTableau[2]->setNumFormat('# ##0');
        $this->xlsStyleTotalTableau[2]->setAlign('right');
        $this->xlsStyleTotalTableau[2]->setFgColor('yellow');
        $this->xlsStyleTotalTableau[2]->setBorder(1);
        $this->xlsStyleTotalTableau[2]->setBorderColor('black');
        $this->xlsStyleTotalTableau[2]->setPattern(0);
        
        $this->xlsStyleTotalTableau[3] = & $this->spreadsheet->addFormat();
        $this->xlsStyleTotalTableau[3]->setColor('black');
        $this->xlsStyleTotalTableau[3]->setSize(10);
        $this->xlsStyleTotalTableau[3]->setBold(true);
        $this->xlsStyleTotalTableau[3]->setNumFormat('# ##0.00 €');
        $this->xlsStyleTotalTableau[3]->setAlign('right');
        $this->xlsStyleTotalTableau[3]->setFgColor('yellow');
        $this->xlsStyleTotalTableau[3]->setBorder(1);
        $this->xlsStyleTotalTableau[3]->setBorderColor('black');
        $this->xlsStyleTotalTableau[3]->setPattern(0);
    }
    // /function setXlsStyles
    
    public function send()
    {
        $this->spreadsheet->send($this->xlsFilename);
    }
}