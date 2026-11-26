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
if (WebUI.verifyElementPresent(findTestObject('Object Repository/Page_Siswa_Penawaran/btn_Terima_Jadwal'), 3, FailureHandling.OPTIONAL)) {
    WebUI.click(findTestObject('Object Repository/Page_Siswa_Penawaran/btn_Terima_Jadwal'))
    WebUI.delay(1)
    WebUI.waitForPageLoad(10)
    WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Siswa_Pembayaran/heading_Pembayaran_DP'))
}
WebUI.closeBrowser()
