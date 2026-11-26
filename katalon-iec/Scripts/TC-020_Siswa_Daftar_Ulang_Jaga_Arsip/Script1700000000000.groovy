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
if (WebUI.verifyElementPresent(findTestObject('Object Repository/Page_Siswa_Penawaran/btn_Daftar_Ulang'), 3, FailureHandling.OPTIONAL)) {
    WebUI.selectOptionByIndex(findTestObject('Object Repository/Page_Siswa_Penawaran/select_Daftar_Ulang_Hari'), 1)
    WebUI.selectOptionByIndex(findTestObject('Object Repository/Page_Siswa_Penawaran/select_Daftar_Ulang_Waktu'), 1)
    WebUI.click(findTestObject('Object Repository/Page_Siswa_Penawaran/btn_Daftar_Ulang'))
    WebUI.delay(1)
    WebUI.verifyTextPresent('Pendaftaran ulang berhasil dibuat', false)
}
WebUI.closeBrowser()
