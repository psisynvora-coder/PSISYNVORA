import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
Helper.login('siswa', 'siswa01', 'Siswa@123')
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/siswa/pembayaran')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Siswa_Pembayaran/heading_Pembayaran_DP'))
if (WebUI.verifyElementPresent(findTestObject('Object Repository/Page_Siswa_Pembayaran/input_bukti_pembayaran'), 3, FailureHandling.OPTIONAL)) {
    WebUI.click(findTestObject('Object Repository/Page_Siswa_Pembayaran/radio_metode_tunai'))
    String fileInvalid = RunConfiguration.getProjectDir() + '/Data Files/bukti-invalid.pdf'
    WebUI.uploadFile(findTestObject('Object Repository/Page_Siswa_Pembayaran/input_bukti_pembayaran'), fileInvalid)
    WebUI.click(findTestObject('Object Repository/Page_Siswa_Pembayaran/btn_kirim_bukti'))
    WebUI.delay(1)
    WebUI.verifyTextPresent('Format bukti pembayaran harus JPG, JPEG, atau PNG.', false)
}
WebUI.closeBrowser()
