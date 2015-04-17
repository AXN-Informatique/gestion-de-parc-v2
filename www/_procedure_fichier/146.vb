Public liste As String

Sub reactiver_spec_reactivable_mp()
'' réactivation des specs de la famille MP présentes dans la liste des specs réactivables
'' de famille MP
'' par duplication de la version
'' avec objet commun à toutes les specs
'' LLR valide puis imprime manuellement
Dim dyna_mp As Recordset
Dim strSql As String
Dim nbMp As Long
Dim i As Long
Dim newPlan As Long
    strSql = "SELECT * FROM [RF11-06] WHERE lib_famille = 'MP'"
    Set dyna_mp = CurrentDb.OpenRecordset(strSql)
    '' nombre de specs à réactiver et validation continuation
    If Not (dyna_mp.EOF) Then
        dyna_mp.MoveLast
        nbMp = dyna_mp.RecordCount
        If MsgBox(nbMp & " SPECS trouvées." & vbCr & "Voulez-vous continuer ?", vbInformation + vbYesNoCancel, "Réactivation des MP") <> vbYes Then Exit Sub
    Else
        MsgBox "Aucune SPEC à réactiver.", vbInformation, "Fin": Exit Sub
    End If
    '' parcourir chaque SPEC
    dyna_mp.MoveFirst
    i = 0
    Do While Not (dyna_mp.EOF)
        newPlan = Dupliquer(False, False, dyna_mp.Fields("id_plan"))
        '' mettre à jour l'objet du plan généré
        CurrentDb.Execute "UPDATE t10_plans SET objet = 'Réactivation suite à un bug informatique - Novembre 2012' WHERE id_plan = " & newPlan
        '' compléter le tableau pour vérification
        liste = liste & ", " & newPlan
    dyna_mp.MoveNext: i = i + 1
    Loop
    Debug.Print liste
    '' copier ici la liste pour mémoire :
    MsgBox "Traitement terminé."
End Sub
