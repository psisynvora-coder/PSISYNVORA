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
WebUI.verifyTextNotPresent('Transfer Bank', false)
if (WebUI.verifyElementPresent(findTestObject('Object Repository/Page_Siswa_Pembayaran/radio_metode_qris'), 3, FailureHandling.OPTIONAL)) {
    WebUI.click(findTestObject('Object Repository/Page_Siswa_Pembayaran/radio_metode_qris'))
    WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Siswa_Pembayaran/panel_qris'))
    WebUI.click(findTestObject('Object Repository/Page_Siswa_Pembayaran/radio_metode_tunai'))
    WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Siswa_Pembayaran/panel_tunai'))
    WebUI.verifyTextPresent('Jln. H. Agussalim No. 150', false)
}
WebUI.closeBrowser()
