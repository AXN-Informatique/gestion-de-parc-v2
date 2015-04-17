// ------------------------------------------------------------------------------------------------------------------------------------------------ //
function DisplayIt(ElementName, ElementImgName)
{
	var Element 	= document.getElementById(ElementName);
	var ElementImg 	= document.getElementById(ElementImgName);
	
	if (Element.style.display == "")
	{
		Element.style.display = "none";
		ElementImg.src = "img/down.gif";
		ElementImg.alt = "Afficher";
	}
	else
	{
		Element.style.display = "";
		ElementImg.src = "img/up.gif";
		ElementImg.alt = "Masquer";
	}
}
// ------------------------------------------------------------------------------------------------------------------------------------------------ //


// ------------------------------------------------------------------------------------------------------------------------------------------------ //

function popup(url, name, rezise, width, height, scroll, centre){
if(centre == 1){
	var top  = (screen.height - height) / 2;
	var left = (screen.width  - width)  / 2;
	pop = window.open(url, name, "top=" + top + ", left=" + left +  ", resizable=" + rezise + ", scrollbars=" + scroll + ", menubar=no,width=" + width + ", height=" + height + ", menubar=no")
	}
else{
	pop = window.open(url, name, ", resizable=" + rezise + ", scrollbars=" + scroll + ", width=" + width + ", height=" + height + ", menubar=no")
	}
	// APPEL : <a href="javascript:popup('toto.asp', 'pop1', 'yes', 800, 600, 'yes', 1)">lien vers popup</a>
}
// ------------------------------------------------------------------------------------------------------------------------------------------------ //


// ------------------------------------------------------------------------------------------------------------------------------------------------ //
// fonction de vérification de champ date au format JJ/MM/AAAA ou JJ/MM/AA
function CheckDate(d_name, d_champ, oblig){
var d  = d_name.value
var ok = true				
if(d == ""){
	if(oblig == true){
		alert("Le champ \"" + d_champ + "\" doit être renseigné.")
		d_name.focus()
		ok = false;
		}
	}
else{
	var separateur = "/";		
	var j  = d.substring(0,2);	
	var m  = d.substring(3,5);	
	var a  = d.substring(6);	
	
	if( isNaN(j) || j < 1 || j > 31){
		ok = false;
		}
	if(isNaN(m) || m < 1 || m > 12){
		ok = false;
		}
	if (isNaN(a) || a.length < 2 || a.length == 3  || a.length > 4){
		ok = false;
		}
	if(d.substring(2,3) != separateur || d.substring(5,6) != separateur){
		ok = false;
		}
	if(ok == false){
		alert("Le champ \"" + d_champ + "\" comporte une date non valide.\nFormat : JJ/MM/AAAA ou JJ/MM/AA")
		ok = false;
		d_name.focus()
		}
	}
return ok;
	// APPEL :  onblur="CheckDate(nom_du_champ, 'libelle du champ', [true]) : true si le champ est obligatoire"
}
// /fonction de vérification de champ date au format JJ/MM/AAAA ou JJ/MM/AA
// ------------------------------------------------------------------------------------------------------------------------------------------------ //

// ------------------------------------------------------------------------------------------------------------------------------------------------ //
// fonction de vérification de champ heure au format hh:mm
function CheckTime(d_name, d_champ, oblig){
var d  = d_name.value
var ok = true				
if(d == ""){
	if(oblig == true){
		alert("Le champ \"" + d_champ + "\" doit être renseigné.")
		d_name.focus()
		ok = false;
		}
	}
else{
	var separateur = ":";		
	var h  = d.substring(0,2);	
	var m  = d.substring(3,5);	
	
	if( isNaN(h) || h < 0) 				{ ok = false; }
	if(isNaN(m) || m < 0 || m > 59) 	{ ok = false; }
	if(d.substring(2,3) != separateur || d.substring(1,2) != separateur) 	{ ok = false; }
	
	if(ok == false)
	{
		alert("Le champ \"" + d_champ + "\" comporte une heure non valide.\nFormat : HH:MM (heures:minutes)")
		ok = false;
		d_name.focus()
		}
	}
return ok;
	// APPEL :  onblur="CheckDate(nom_du_champ, 'libelle du champ', [true]) : true si le champ est obligatoire"
}
// /fonction de vérification de champ date au format JJ/MM/AAAA ou JJ/MM/AA
// ------------------------------------------------------------------------------------------------------------------------------------------------ //


// ------------------------------------------------------------------------------------------------------------------------------------------------ //
// Contrôle sur le champ mail
function CheckMail(champ_email, libelle_champ, oblig)
{
	var msg_invalid_mail = 'Adresse mail invalide dans le champ "' + libelle_champ + '"';
	var email = champ_email.value;
	
	if (oblig == true)	// vérif existance
	{
		if (email == "") { alert('Merci de saisir le champ "' + libelle_champ + '"'); return false; }
	}
	
	// vérif format
	if(email == "" || email.indexOf(".") == -1 || email.indexOf("@") == -1 || email.indexOf(" ") != -1 || email.indexOf(";") != -1)
	{ alert(msg_invalid_mail); return false; }
	else
	{
		var place = email.indexOf("@", 1);
		var point = email.indexOf(".", place + 1);
		i = 0;
		for(j = 0; j < email.length - 1; j++)
		{
			if(email.charAt(j) == "@") { i++; arobase = i; }
		}
		if ((place > -1) && (email.length > 2) && (point > 1) && i == 1) { return true; }
		else { alert(msg_invalid_mail); return false; }
	}
}
// /Contrôle sur le champ mail
// ------------------------------------------------------------------------------------------------------------------------------------------------ //



//méthode HTTPRequest pour intérrogation serveur via PHP -----------------------------------------
function httprequest(fichier) {
	if(window.XMLHttpRequest) // FIREFOX
		xhr_object = new XMLHttpRequest(); 
	else if(window.ActiveXObject) // IE
		xhr_object = new ActiveXObject("Microsoft.XMLHTTP"); 
	else 
		return(false); 
	
	// Si detection ?
	var d = new Date();
	if (fichier.lastIndexOf('?') != -1){
		fichier += '&';
	} else {
		fichier += '?';
	}
	fichier += '&'+d.getTime();
	
	xhr_object.open("GET", fichier, false); 
	xhr_object.send(null); 
	if(xhr_object.readyState == 4) return(xhr_object.responseText);
	else return(false);
}
