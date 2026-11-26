import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
Helper.login('siswa', 'siswa01', 'Siswa@123')
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/siswa/penawaran-jadwal')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Siswa_Penawaran/heading_Penawaran_Jadwal'))
if (WebUI.verifyElementPresent(findTestObject('Object Repository/Page_Siswa_Penawaran/btn_Tolak_Jadwal'), 3, FailureHandling.OPTIONAL)) {
    WebUI.click(findTestObject('Object Repository/Page_Siswa_Penawaran/btn_Tolak_Jadwal'))
    WebUI.setText(findTestObject('Object Repository/Page_Siswa_Penawaran/textarea_Alasan_Penolakan'), 'Bentrok dengan jadwal sekolah')
    WebUI.selectOptionByIndex(findTestObject('Object Repository/Page_Siswa_Penawaran/select_Alternatif_Hari'), 1)
    WebUI.selectOptionByIndex(findTestObject('Object Repository/Page_Siswa_Penawaran/select_Alternatif_Waktu'), 1)
    WebUI.click(findTestObject('Object Repository/Page_Siswa_Penawaran/btn_Kirim_Pengajuan_Perubahan'))
    WebUI.delay(1)
}
Helper.logout()

Helper.login('owner', 'owner01', 'Owner@123')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Owner_Dashboard/section_Ubah_Jadwal'))
if (WebUI.verifyElementPresent(findTestObject('Object Repository/Page_Owner_Dashboard/link_Tawarkan_Jadwal_Baru'), 3, FailureHandling.OPTIONAL)) {
    WebUI.click(findTestObject('Object Repository/Page_Owner_Dashboard/link_Tawarkan_Jadwal_Baru'))
    WebUI.waitForPageLoad(10)
    WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Owner_Penawaran_Detail/heading_Detail_Pengajuan'))
    WebUI.selectOptionByIndex(findTestObject('Object Repository/Page_Owner_Penawaran_Detail/select_kelas_alternatif'), 1)
    WebUI.click(findTestObject('Object Repository/Page_Owner_Penawaran_Detail/btn_kirim_penawaran_baru'))
}
WebUI.closeBrowser()
