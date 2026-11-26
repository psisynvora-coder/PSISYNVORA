import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
Helper.login('siswa', 'siswa01', 'Siswa@123')
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/siswa/konfirmasi')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Siswa_Konfirmasi/heading_Konfirmasi'))
if (WebUI.verifyElementPresent(findTestObject('Object Repository/Page_Siswa_Konfirmasi/btn_Bersedia'), 3, FailureHandling.OPTIONAL)) {
    WebUI.click(findTestObject('Object Repository/Page_Siswa_Konfirmasi/btn_Bersedia'))
    WebUI.delay(1)
    WebUI.verifyTextPresent('Konfirmasi keikutsertaan Anda', false)
}
WebUI.closeBrowser()
