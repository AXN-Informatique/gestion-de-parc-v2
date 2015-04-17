<?php if (isset($_GET["invalidlogin"])) ERROR("Login ou mot de passe non valide", false); ?>
<div align="center" style="margin-top:40px;margin-bottom:40px;">
	<div style="background:url(img/home/img_home_connexion2.gif) no-repeat;width:700px;height:250px;border:solid 1px #E0AD37;">
		<div style="margin-left:150px;margin-top:60px;">
			<form action="index.php" method="post" name="frmConnect2" style="margin:0;">
			<table border="0" cellspacing="0" cellpadding="0" _align="center">
				<tr>
					<td style="border:solid 1px #040000;border-right:0;padding:5px;padding-left:50px;padding-right:50px;background:#fdeabc;" valign="top">
						<div style="font-family:trebuchet ms;font-size:18px;font-weight:bold;color:#585858;">Connexion sécurisée</div>
						<table width="100%" border="0" cellspacing="01" cellpadding="0">
							<tr>
								<td class="LibelleConnect">Login</td>
								<td><input type="text" class="inputConnect" name="login" style="width:100px;b_ackground:#fdeabc;color:017dc5;border:solid 1px #E0AD37;"></td>
							</tr><tr>
								<td class="LibelleConnect">Password</td>
								<td><input type="password" class="inputConnect" name="pass" style="width:100px;b_ackground:#fdeabc;color:017dc5;border:solid 1px #E0AD37;"></td>
							</tr><tr>
								<td colspan="2" align="center" style="padding-top:10px;"><input type="submit" name="submit" value="    Connexion" class="BTNConnectOff" onMouseOver="this.className='BTNConnectOver';" onMouseOut="this.className='BTNConnectOff';"></td>
							</tr>
						</table>
					</td>
					<td><img src="img/img_connect1.jpg"></td>
				</tr>
			</table>
			</form>
		</div>
	</div>
</div>

<!-- <div align="center"><img src="img/home/img_home5.gif" style="border:solid 1px #E0AD37;"></div> -->
<SCRIPT LANGUAGE="JavaScript" TYPE="text/javascript">
<!--
frmConnect2.login.focus();
//-->
</SCRIPT>